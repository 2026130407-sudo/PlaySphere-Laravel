<?php

namespace Tests\Feature\Player;

use App\Enums\GameSource;
use App\Models\Game;
use App\Models\GameProvider;
use App\Services\Games\GameFrame;
use App\Services\Games\GameManager;
use App\Services\Games\GameVersions;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Tests\GameFiles;
use Tests\PlayerTestCase;

/** What players see of Game Management, how uploaded games are closed off, and that they never earn anything. */
class GameLibraryTest extends PlayerTestCase
{
    use GameFiles;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpGameFiles();
    }

    /** The games that the page gives to its scripts. */
    private function library(string $page = '/games'): array
    {
        preg_match('/window\.PS_BOOT=JSON\.parse\((\'.*?\')\);/', $this->get($page)->assertOk()->getContent(), $found);
        $json = json_decode('"'.str_replace(['\\\'', '"'], ["'", '\\"'], substr($found[1], 1, -1)).'"');

        return array_column(json_decode($json, true)['games'], null, 'id');
    }

    /** Follows "play" to the start page of an uploaded game. */
    private function frame(string $code = 'dots'): string
    {
        return $this->get("/games/$code/play")->assertRedirect()->headers->get('Location');
    }

    private function assertClosed(TestResponse $response): void
    {
        $policy = $response->headers->get('Content-Security-Policy');
        foreach (["default-src 'none'", "frame-src 'none'", "object-src 'none'", "form-action 'none'", "frame-ancestors 'self'"] as $rule) {
            $this->assertStringContainsString($rule, $policy);
        }
        $this->assertMatchesRegularExpression('/; sandbox allow-scripts$/D', $policy);
        $this->assertStringNotContainsString('allow-same-origin', $policy);
        // every source is the folder of this one version, never the whole website and never the internet
        preg_match('/connect-src (\S+)/', $policy, $connect);
        $this->assertMatchesRegularExpression('~^http://localhost/game-files/[a-z0-9.]+/$~', $connect[1]);
        $this->assertStringNotContainsString('https:', $policy);
        $this->assertSame('nosniff', $response->headers->get('X-Content-Type-Options'));
        $this->assertStringContainsString('camera=()', $response->headers->get('Permissions-Policy'));
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        $this->assertSame([], $response->headers->getCookies());
    }

    public function test_the_library_has_the_24_games_as_before(): void
    {
        $library = $this->library();
        $this->assertCount(24, $library);
        $this->assertSame(['id' => 'sudoku', 't' => 'Sudoku', 'c' => 'Puzzle', 'dur' => '5-20 min', 'd' => 'Fill the grid so each row, column and box holds 1-9.', 'how' => 'Select a cell and enter a number.', 'goal' => 'Solve a puzzle', 'conn' => true, 'diff' => 'Medium'], $library['sudoku']);
        $this->assertFalse($library['snaker-io']['conn']);
        $this->get('/games')->assertSee('24 playable games')->assertHeader('Content-Security-Policy', "frame-src 'self'");
    }

    public function test_only_published_games_are_visible_and_playable(): void
    {
        $game = $this->uploaded();
        $admin = $this->admin();
        $manager = app(GameManager::class);
        $visible = fn () => isset($this->library()['dots']);
        $this->assertFalse($visible());
        $this->get('/games/dots/play')->assertNotFound()->assertSee('not available right now');

        $manager->publish($game, $admin);
        $card = $this->library()['dots'];
        $this->assertSame(['Dots', 'Puzzle', '5 min', 'Connect all the dots.', false, 'Easy', 'upload', '/games/dots/cover?v=test.web'], [$card['t'], $card['c'], $card['dur'], $card['d'], $card['conn'], $card['diff'], $card['src'], $card['cover']]);
        $this->assertArrayHasKey('dots', $this->library('/'));
        $this->get('/games')->assertSee('25 playable games');
        $start = $this->frame();
        $this->get($start)->assertOk();

        foreach (['unpublish' => 'unpublish', 'archive' => 'archive'] as $step) {
            $manager->$step($game, $admin);
            $this->assertFalse($visible(), $step);
            $this->get('/games/dots/play')->assertNotFound();
            // the pass that somebody still has stops at once
            $this->get($start)->assertNotFound();
        }
        $manager->delete($game, $admin);
        $this->assertFalse($visible());

        $manager->unpublish(Game::find('2048'), $admin);
        $this->assertCount(23, $this->library());
        $this->get('/games/2048/play')->assertNotFound();
    }

    public function test_the_files_of_an_uploaded_game_are_closed_off(): void
    {
        $this->uploaded(published: true);
        $start = $this->frame();
        $page = $this->get($start)->assertOk()->assertHeader('Content-Type', 'text/html; charset=utf-8');
        $this->assertClosed($page);
        // the helper comes before everything of the game
        $this->assertMatchesRegularExpression('~<head><script>/\* Runs inside.+</script><title>Dots~s', $page->getContent());

        $folder = substr($start, 0, -strlen('index.html'));
        $script = $this->get($folder.'js/game.js')->assertOk()->assertHeader('Content-Type', 'text/javascript; charset=utf-8')->assertHeader('Access-Control-Allow-Origin', '*');
        $this->assertClosed($script);
        $this->assertClosed($this->get($folder.'img/dot.png')->assertOk()->assertHeader('Content-Type', 'image/png'));

        foreach (['', 'js', 'js/', 'missing.js', '../index.html', 'js/../../index.html', '..%2f..%2findex.html', 'js%5cgame.js', 'index.html%00.png', '.env', 'C:/windows/win.ini'] as $path) {
            $this->assertContains($this->get($folder.$path)->status(), [404], $path);
        }
    }

    public function test_a_pass_cannot_be_changed_or_used_for_ever(): void
    {
        $game = $this->uploaded(published: true);
        $other = $this->uploaded('Secret');
        $start = $this->frame();
        preg_match('~/game-files/p\.(\d+)\.(\d+)\.([a-f0-9]+)/~', $start, $pass);
        $this->assertSame((string) $game->active_version_id, $pass[1]);
        $try = fn (string $kind, int|string $id, int|string $until, string $sign) => $this->get("/game-files/$kind.$id.$until.$sign/index.html")->status();
        $this->assertSame(200, $try('p', $pass[1], $pass[2], $pass[3]));
        $this->assertSame([404, 404, 404, 404], [$try('p', $other->active_version_id, $pass[2], $pass[3]), $try('v', $pass[1], $pass[2], $pass[3]), $try('p', $pass[1], $pass[2] + 1, $pass[3]), $try('p', $pass[1], $pass[2], str_repeat('0', 40))]);

        // a preview works before publication, but only with its own pass
        $preview = app(GameFrame::class)->previewUrl($other, $other->activeVersion);
        $this->assertClosed($this->get($preview)->assertOk());

        // passes are checked with the clock of the computer, not with the clock of the test
        config(['games.play_minutes' => -1]);
        $this->get($this->frame())->assertNotFound();
    }

    public function test_another_version_replaces_the_old_one_for_players(): void
    {
        $game = $this->uploaded(published: true);
        $old = $this->frame();
        $admin = $this->admin();
        $version = app(GameVersions::class)->upload($game, $this->zip(['index.html' => '<p>second</p>']), $admin);
        $this->assertStringNotContainsString('second', $this->get($this->frame())->getContent());
        app(GameVersions::class)->activate($game, $version, $admin);
        $this->assertStringContainsString('second', $this->get($this->frame())->getContent());
        $this->get($old)->assertNotFound();
    }

    public function test_a_game_with_lost_files_fails_gracefully(): void
    {
        $game = $this->uploaded(published: true);
        unlink($this->folderOf($game->activeVersion).'/index.html');
        $this->get('/games/dots/play')->assertNotFound()->assertSee('not available right now');
    }

    public function test_a_preview_of_a_built_in_game_is_closed_off_too(): void
    {
        $page = $this->get(app(GameFrame::class)->previewUrl(Game::find('snake'), null))->assertOk();
        $this->assertStringContainsString('sandbox allow-scripts', $page->headers->get('Content-Security-Policy'));
        $this->assertStringContainsString('<base href="http://localhost/arcade/">', $page->getContent());
        $this->assertSame(0, DB::table('game_plays')->count());
        // players still get the original file
        $this->get('/games/snake/play')->assertRedirect('http://localhost/arcade/snake.html');
    }

    public function test_an_uploaded_game_never_earns_anything(): void
    {
        $this->uploaded(published: true);
        $player = $this->player();
        $this->as($player);
        $token = $this->api('game/open', ['game' => 'dots'])->assertOk()->json('play');
        $this->travel(60)->seconds();
        // exactly what a changed browser could send
        $this->api('game/complete', ['game' => 'dots', 'play' => $token, 'event' => 1, 'score' => 100])->assertStatus(409)->assertJson(['error' => 'no_reward']);
        // its ticket is not good for another game either
        $this->api('game/complete', ['game' => '2048', 'play' => $token, 'event' => 1, 'score' => 20000])->assertStatus(409)->assertJson(['error' => 'unknown_play']);
        $this->api('saves/store', ['game' => 'dots', 'rev' => 0, 'data' => []])->assertNotFound();
        $this->assertSame([0, 0, 0], [DB::table('reward_transactions')->count(), DB::table('game_completions')->count(), $this->progress($player)->xp]);
        $this->api('import/run', ['id' => str_repeat('a', 32), 'state' => ['ledger' => [['id' => 'game:dots:2026-12-01', 'label' => 'x', 'xp' => 150, 'pts' => 75, 'day' => '2026-12-01', 'ts' => 1796000000000]], 'sessions' => [['game' => 'dots', 'day' => '2026-12-01', 'ts' => 1796000000000, 'r' => 'reward']]]]);
        $this->assertSame([0, 0], [DB::table('reward_transactions')->count(), DB::table('game_completions')->count()]);
        $this->assertBalanced($player);
    }

    public function test_amounts_of_a_built_in_game_are_used_once_a_day_and_old_rewards_stay(): void
    {
        $player = $this->player();
        $this->as($player);
        $this->finish('snake')->assertJson(['result' => 'reward']);
        $this->assertSame([150, 75], [$this->progress($player)->xp, $this->progress($player)->points]);
        $admin = $this->admin();
        app(GameManager::class)->rewards(Game::find('snake'), true, 300, 10, $admin);
        app(GameManager::class)->rewards(Game::find('sudoku'), true, 40, 5, $admin);
        $this->finish('snake', wait: 90, event: 2)->assertJson(['result' => 'repeat']);
        $this->finish('sudoku')->assertJson(['result' => 'reward']);
        $this->assertSame([190, 80], [$this->progress($player)->xp, $this->progress($player)->points]);
        $this->assertSame([40, 5], [$this->library()['sudoku']['xp'], $this->library()['sudoku']['pts']]);

        app(GameManager::class)->rewards(Game::find('pac-man'), false, 150, 75, $admin);
        $this->finish('pac-man')->assertStatus(409);
        $this->finish('snaker-io')->assertStatus(409);
        $this->assertSame(190, $this->progress($player)->xp);
        $this->assertBalanced($player);
    }

    public function test_a_game_that_is_taken_out_keeps_its_history(): void
    {
        $player = $this->player();
        $this->as($player);
        $this->finish('snake')->assertJson(['result' => 'reward']);
        $token = $this->api('game/open', ['game' => 'sudoku'])->json('play');
        $admin = $this->admin();
        app(GameManager::class)->archive(Game::find('snake'), $admin);
        app(GameManager::class)->unpublish(Game::find('sudoku'), $admin);
        $this->api('game/open', ['game' => 'snake'])->assertNotFound()->assertJson(['error' => 'game_unavailable']);
        // somebody who had already started may finish
        $this->travel(60)->seconds();
        $this->api('game/complete', ['game' => 'sudoku', 'play' => $token, 'event' => 1, 'score' => (int) Game::find('sudoku')->min_score])->assertJson(['result' => 'reward']);
        $this->assertSame([2, 2, 300], [DB::table('reward_transactions')->count(), DB::table('game_completions')->count(), $this->progress($player)->xp]);
        $this->assertMatchesRegularExpression('/formerGames.{1,40}snake.{1,20}Snake Rush/', $this->get('/profile')->getContent());
    }

    public function test_external_games_depend_on_their_website(): void
    {
        $website = GameProvider::create(['name' => 'Site', 'domain' => 'play.gamesite.com', 'is_active' => true]);
        $game = app(GameManager::class)->create(['details' => ['title' => 'Far', 'category' => 'Puzzle', 'difficulty' => 'easy', 'duration' => '5 min', 'description' => 'A game far away.', 'full_description' => null, 'controls' => 'Mouse.', 'tags' => null],
            'source' => GameSource::External, 'url' => 'https://play.gamesite.com/far/', 'embed_title' => null, 'pictures' => ['cover_path' => 'images/test.webp']], $admin = $this->admin());
        app(GameManager::class)->publish($game, $admin, seen: true);
        $this->assertSame(['external', false], [$this->library()['far']['src'], $this->library()['far']['conn']]);
        $this->get('/games')->assertHeader('Content-Security-Policy', "frame-src 'self' https://play.gamesite.com");
        $this->get('/games/far/play')->assertRedirect('https://play.gamesite.com/far/');
        // no address in the request can change where it goes
        $this->get('/games/far/play?url=https://evil.com&v=1')->assertRedirect('https://play.gamesite.com/far/');
        $website->update(['is_active' => false]);
        $this->assertArrayNotHasKey('far', $this->library());
        $this->get('/games/far/play')->assertNotFound();
        $this->get('/games')->assertHeader('Content-Security-Policy', "frame-src 'self'");
    }

    public function test_text_of_administrators_cannot_become_code(): void
    {
        $this->uploaded(published: true);
        Game::whereKey('dots')->update(['title' => '</script><script>alert(1)</script>', 'category' => 'Other']);
        $this->get('/games')->assertDontSee('<script>alert(1)', false);
        $main = file_get_contents(public_path('js/main.js')).file_get_contents(public_path('js/games.js')).file_get_contents(public_path('js/learn.js'));
        foreach (['${g.t}</h3>', '>${g.c}<', '>${g.d}<', '${g.how}', '${g.goal}<'] as $raw) {
            $this->assertStringNotContainsString($raw, $main);
        }
    }

    public function test_the_page_opens_foreign_games_in_a_closed_frame(): void
    {
        $script = file_get_contents(public_path('js/games.js'));
        $this->assertStringContainsString("f.setAttribute('sandbox',g.src==='external'?'allow-scripts allow-same-origin':'allow-scripts')", $script);
        $this->assertSame(['allow-scripts', 'allow-scripts allow-same-origin'], [GameFrame::SANDBOX, GameFrame::SANDBOX_EXTERNAL]);
    }
}
