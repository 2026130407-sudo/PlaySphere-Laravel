<?php

namespace Tests\Feature\Admin;

use App\Enums\GameStatus;
use App\Enums\RoleName;
use App\Models\AdminActivityLog;
use App\Models\Game;
use App\Models\GameCategory;
use App\Models\GameProvider;
use App\Models\Player;
use App\Services\Games\GameManager;
use App\Services\Player\Accounts;
use Database\Seeders\CatalogueSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\AdminTestCase;
use Tests\GameFiles;

/** Game Management: who may do what, the pages, the statuses, categories, approved websites and rewards. */
class GameTest extends AdminTestCase
{
    use GameFiles;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpGameFiles();
    }

    private function website(string $domain = 'play.gamesite.com'): GameProvider
    {
        return GameProvider::create(['name' => 'Game site', 'domain' => $domain, 'is_active' => true]);
    }

    private function external(array $changes = []): array
    {
        return $changes + ['source' => 'external', 'title' => 'Far Game', 'external_url' => 'https://play.gamesite.com/far/', 'package' => null];
    }

    private function statusOf(string $code): GameStatus
    {
        return Game::withTrashed()->findOrFail($code)->status;
    }

    public function test_guests_and_players_get_nothing(): void
    {
        $this->uploaded();
        $player = app(Accounts::class)->create(['username' => 'Tester', 'email' => 'tester@example.test', 'password' => 'Quiet-river-42']);

        foreach (['/admin/games', '/admin/games/all', '/admin/games/create', '/admin/games/dots', '/admin/games/dots/preview', '/admin/games/uploads', '/admin/games/dots/image/cover'] as $page) {
            $this->get($page)->assertRedirect('/admin/login');
        }
        $this->patch('/admin/games/dots/publish')->assertRedirect('/admin/login');
        $this->actingAs($player, 'player');
        $this->get('/admin/games')->assertRedirect('/admin/login');
        $this->patch('/admin/games/dots/publish')->assertRedirect('/admin/login');
        $this->assertSame(GameStatus::Ready, $this->statusOf('dots'));
        $this->assertInstanceOf(Player::class, $player);
    }

    public static function rights(): array
    {
        // [address, method, Admin, Moderator]; a Super Admin may do everything
        return [
            ['', 'get', true, true], ['/all', 'get', true, true], ['/activity', 'get', true, true], ['/uploads', 'get', true, true], ['/categories', 'get', true, true], ['/dots', 'get', true, true], ['/2048', 'get', true, true],
            ['/create', 'get', true, false], ['', 'post', true, false], ['/dots/edit', 'get', true, false], ['/dots', 'put', true, false], ['/dots/preview', 'get', true, false], ['/dots/draft', 'patch', true, false],
            ['/dots/versions', 'post', true, false], ['/live/versions', 'post', true, false], ['/categories/create', 'get', true, false], ['/categories', 'post', true, false],
            // what players see is decided by a Super Admin
            ['/dots/publish', 'patch', false, false], ['/live/unpublish', 'patch', false, false], ['/dots/archive', 'patch', false, false], ['/dots/restore', 'patch', false, false], ['/dots', 'delete', false, false],
            ['/2048/rewards', 'patch', false, false], ['/live/edit', 'get', false, false], ['/live', 'put', false, false], ['/2048/edit', 'get', false, false],
            ['/websites', 'get', false, false], ['/websites/create', 'get', false, false], ['/websites', 'post', false, false],
        ];
    }

    public function test_every_address_checks_the_role(): void
    {
        $this->uploaded();
        $this->uploaded('Live', published: true);
        $version = Game::find('live')->active_version_id;
        $rights = [...self::rights(), ["/live/versions/$version/activate", 'patch', false, false], ["/live/versions/$version", 'delete', false, false]];

        foreach ([RoleName::Admin, RoleName::Moderator] as $column => $role) {
            $this->actingAs($this->admin($role));
            foreach ($rights as $right) {
                // allowed requests are only counted as "not refused"; whether they work is tested below
                $allowed = $right[2 + $column];
                if ($allowed && $right[1] !== 'get') {
                    continue;
                }
                $status = $this->{$right[1]}('/admin/games'.$right[0])->status();
                $this->assertSame($allowed ? 200 : 403, $status, "$role->value: $right[1] $right[0]");
            }
        }
        $this->assertSame([GameStatus::Ready, GameStatus::Published], [$this->statusOf('dots'), $this->statusOf('live')]);

        $this->actingAs($this->admin());
        foreach ($rights as $right) {
            $right[1] === 'get' && $this->get('/admin/games'.$right[0])->assertOk();
        }
    }

    public function test_the_menu_and_the_overview_show_real_numbers(): void
    {
        $this->actingAs($this->admin(RoleName::Moderator))->get('/admin/dashboard')->assertSee('Game Management')->assertSee(route('admin.games.index'), false);
        $this->uploaded(published: true);
        $page = $this->actingAs($this->admin())->get('/admin/games')->assertOk()->assertSee('Uploaded version 1 of the game')->getContent();
        preg_match_all('~between gap-2"><div class="text-secondary">([^<]+)</div>.*?<div class="figure-value">(\d+)<~s', $page, $found);
        $this->assertSame(['All games' => '25', 'Built-in' => '24', 'Uploaded' => '1', 'External' => '0', 'Draft' => '0', 'Validating' => '0', 'Ready for preview' => '0',
            'Validation failed' => '0', 'Published' => '25', 'Unpublished' => '0', 'Archived' => '0'], array_combine($found[1], $found[2]));
    }

    public static function searches(): array
    {
        return [
            ['search=dots', 1], ['search=connect+all', 1], ['search=calm', 1], ['search=uploaded', 1], ['search=built-in', 24], ['search=%25', 0], ['search=nothing-like-this', 0],
            ['source=upload', 1], ['source=builtin', 24], ['source=external', 0], ['source=wrong', 25], ['status=published', 24], ['status=ready', 1], ['status=draft', 0], ['status=deleted', 0],
            ['category=Quiz', 1], ['category=Unknown', 25], ['difficulty=hard', 1], ['rewards=yes', 23], ['rewards=no', 2], ['rewards=no&source=builtin', 1], ['search=puzzle&difficulty=easy&source=builtin', 4],
        ];
    }

    #[DataProvider('searches')]
    public function test_search_and_filters(string $query, int $count): void
    {
        $this->uploaded();
        $this->actingAs($this->admin())->get('/admin/games/all?'.$query)->assertOk()->assertViewHas('games', fn ($games) => $games->total() === $count);
    }

    public function test_pages_keep_the_filters(): void
    {
        $this->uploaded('Zebra');
        $this->actingAs($this->admin());
        $this->get('/admin/games/all?source=builtin&rewards=yes&sort=newest')->assertOk()->assertSee('source=builtin&amp;rewards=yes&amp;sort=newest&amp;page=2', false)->assertSee('23 games found')->assertDontSee('page=3', false)->assertDontSee('Zebra');
        $this->get('/admin/games/all?source=builtin&rewards=yes&sort=newest&page=2')->assertOk()->assertViewHas('games', fn ($games) => $games->count() === 11);
    }

    public function test_the_order(): void
    {
        $this->uploaded('Zebra');
        $this->travel(1)->hours();
        $this->uploaded('Aardvark');
        $this->actingAs($this->admin());
        $first = fn (string $sort) => $this->get('/admin/games/all?source=upload&sort='.$sort)->viewData('games')->first()->code;
        $this->assertSame(['aardvark', 'zebra', 'aardvark'], [$first('newest'), $first('oldest'), $first('title')]);
        $this->assertSame('aardvark', $this->get('/admin/games/all?sort=newest')->viewData('games')->first()->code);
    }

    public function test_a_game_goes_from_the_form_to_publication_and_back(): void
    {
        $boss = $this->admin();
        $this->actingAs($author = $this->admin(RoleName::Admin));
        $this->get('/admin/games/create')->assertOk()->assertSee('HTML5 ZIP file')->assertSee('External address')->assertSee('at most 50 MB');
        $this->post('/admin/games', $this->form(['picture' => UploadedFile::fake()->image('p.png', 800, 480)]))->assertSessionHasNoErrors()->assertRedirect('/admin/games/dots');
        $game = Game::findOrFail('dots');
        $this->assertSame(['Dots', '5-10 min', 'calm, dots', GameStatus::Ready, false, false, $author->id], [$game->title, $game->duration, $game->tags, $game->status, $game->earns_rewards, $game->completion_verified, $game->created_by]);
        $this->assertSame([960, 576, IMAGETYPE_WEBP], array_slice(getimagesize(Storage::disk('games')->path($game->cover_path)), 0, 3));
        $this->get('/admin/games/dots')->assertOk()->assertSee('A Super Admin can publish it')->assertDontSee('Publish game')->assertSee('3 files')->assertSee('dots.zip')->assertSee('No rewards.');
        $this->get('/admin/games/dots/image/cover')->assertOk()->assertHeader('Content-Type', 'image/webp');
        $this->get('/games/dots/cover')->assertNotFound();

        $this->actingAs($boss);
        $preview = $this->get('/admin/games/dots/preview')->assertOk()->assertSee('sandbox="allow-scripts"', false)->assertSee('Publish game')->assertSee('Save as draft')->assertDontSee('allow-same-origin');
        $this->assertSame("frame-src 'self'", $preview->headers->get('Content-Security-Policy'));
        $this->assertSame(GameStatus::Ready, $this->statusOf('dots'));
        $this->patch('/admin/games/dots/draft')->assertSessionHas('status');
        $this->assertSame(GameStatus::Draft, $this->statusOf('dots'));
        $this->patch('/admin/games/dots/publish')->assertSessionHas('status');
        $this->assertSame([GameStatus::Published, $boss->id], [$this->statusOf('dots'), Game::find('dots')->published_by]);
        $this->patch('/admin/games/dots/publish')->assertSessionHas('error');
        $this->get('/games/dots/cover')->assertOk();
        $this->patch('/admin/games/dots/unpublish')->assertSessionHas('status');
        $this->get('/games/dots/cover')->assertNotFound();
        $this->patch('/admin/games/dots/archive')->assertSessionHas('status');
        $this->get('/admin/games/dots/edit')->assertForbidden();
        $this->patch('/admin/games/dots/publish')->assertSessionHas('error');
        $this->patch('/admin/games/dots/restore')->assertSessionHas('status');
        $this->assertSame(GameStatus::Unpublished, $this->statusOf('dots'));

        $this->assertSame(['game.create', 'game.upload', 'game.preview', 'game.draft', 'game.publish', 'game.unpublish', 'game.archive', 'game.restore'],
            AdminActivityLog::where('subject_code', 'dots')->orderBy('id')->pluck('action')->all());
        $this->get('/admin/games/activity?game=dots')->assertOk()->assertSee('Published the game')->assertSee('Game dots')->assertSee($author->name);
        $this->get('/admin/activity-log?action=game.publish')->assertOk()->assertSee('Published the game')->assertSee('Game dots');
    }

    public static function mistakes(): array
    {
        return [
            'no title' => [['title' => ''], 'title'], 'long title' => [['title' => str_repeat('a', 61)], 'title'], 'unknown category' => [['category' => 'Nope'], 'category'],
            'difficulty' => [['difficulty' => 'extreme'], 'difficulty'], 'duration' => [['duration' => 'long'], 'duration'], 'range' => [['duration' => '10-5'], 'duration'],
            'description' => [['description' => 'short'], 'description'], 'instructions' => [['controls' => ''], 'controls'], 'tags' => [['tags' => 'ok, <b>'], 'tags'],
            'too many tags' => [['tags' => 'a,b,c,d,e,f,g,h,i,j,k'], 'tags'], 'no cover' => [['cover' => null], 'cover'], 'no source' => [['source' => ''], 'source'],
            'built-in again' => [['source' => 'builtin'], 'source'], 'status' => [['status' => 'published'], 'status'], 'rewards' => [['earns_rewards' => 1], 'earns_rewards'],
            'both sources' => [['external_url' => 'https://play.gamesite.com/'], 'external_url'], 'zip for an address' => [['source' => 'external', 'external_url' => 'https://play.gamesite.com/'], 'package'],
        ];
    }

    #[DataProvider('mistakes')]
    public function test_the_form_explains_mistakes(array $changes, string $field): void
    {
        $this->website();
        $this->actingAs($this->admin())->post('/admin/games', $this->form($changes))->assertSessionHasErrors($field);
        $this->assertSame([24, []], [Game::count(), Storage::disk('games')->allFiles()]);
    }

    public function test_a_false_picture_is_refused(): void
    {
        $this->actingAs($this->admin());
        $this->post('/admin/games', $this->form(['cover' => UploadedFile::fake()->createWithContent('cover.png', '<?php echo 1;')]))->assertSessionHasErrors('cover');
        $this->post('/admin/games', $this->form(['cover' => UploadedFile::fake()->image('small.png', 100, 60)]))->assertSessionHasErrors('cover');
        $this->assertSame(24, Game::count());
    }

    public function test_a_built_in_game_can_be_edited_but_keeps_its_code_file_and_history(): void
    {
        $this->actingAs($this->admin());
        $file = md5_file(public_path('arcade/2048.html'));
        $edit = ['source' => null, 'package' => null, 'title' => '2048 <b>Classic</b>', 'cover' => null];
        $this->get('/admin/games/2048/edit')->assertOk()->assertSee('Players see your changes at once');
        $this->put('/admin/games/2048', $this->form($edit))->assertSessionHasNoErrors()->assertRedirect('/admin/games/2048');
        $game = Game::find('2048');
        $this->assertSame(['2048', 'builtin', '2048 <b>Classic</b>', null, true, 'Reach the 2048 tile', 18000], [$game->code, $game->source->value, $game->title, $game->cover_path, $game->earns_rewards, $game->goal, $game->min_score]);
        $this->get('/admin/games/2048')->assertOk()->assertSee('2048 &lt;b&gt;Classic', false)->assertDontSee('<b>Classic', false);
        $this->assertStringContainsString('title', AdminActivityLog::where('action', 'game.update')->value('description'));

        // another cover, then another one: the first file is deleted
        $this->put('/admin/games/2048', $this->form(['cover' => UploadedFile::fake()->image('a.png', 960, 576)] + $edit))->assertSessionHasNoErrors();
        $old = Game::find('2048')->cover_path;
        $this->put('/admin/games/2048', $this->form(['cover' => UploadedFile::fake()->image('b.png', 500, 300)] + $edit))->assertSessionHasNoErrors();
        $this->assertSame([Game::find('2048')->cover_path], Storage::disk('games')->allFiles());
        $this->assertNotSame($old, Game::find('2048')->cover_path);

        // loading the catalogue again does not undo what an administrator changed
        $this->seed(CatalogueSeeder::class);
        $this->assertSame('2048 <b>Classic</b>', Game::find('2048')->title);

        // the source cannot change, it cannot be deleted and it has no versions
        $this->put('/admin/games/2048', $this->form(['cover' => null, 'package' => null]))->assertSessionHasErrors('source');
        $this->delete('/admin/games/2048')->assertSessionHas('error');
        $this->post('/admin/games/2048/versions', ['package' => $this->zip()])->assertForbidden();
        $this->patch('/admin/games/2048/archive')->assertSessionHas('status');
        $this->delete('/admin/games/2048')->assertSessionHas('error');
        $this->assertNotNull(Game::find('2048'));
        $this->patch('/admin/games/2048/restore');
        $this->patch('/admin/games/2048/publish')->assertSessionHas('status');
        $this->assertSame([GameStatus::Published, $file], [$this->statusOf('2048'), md5_file(public_path('arcade/2048.html'))]);
    }

    public function test_deleting_keeps_records_versions_and_files(): void
    {
        $game = $this->uploaded(published: true);
        $player = app(Accounts::class)->create(['username' => 'Tester', 'email' => 'tester@example.test', 'password' => 'Quiet-river-42']);
        DB::table('game_plays')->insert(['token' => str_repeat('a', 22), 'user_id' => $player->id, 'game' => 'dots', 'counted' => 1, 'day' => '2026-12-29', 'started_at' => now()]);
        $this->actingAs($this->admin());
        $this->delete('/admin/games/dots')->assertSessionHas('error');
        $this->patch('/admin/games/dots/unpublish');
        $this->patch('/admin/games/dots/archive');
        $this->delete('/admin/games/dots')->assertRedirect('/admin/games/all');
        $this->assertNull(Game::find('dots'));
        $this->assertSame([1, 1], [DB::table('game_plays')->where('game', 'dots')->count(), DB::table('game_versions')->count()]);
        $this->assertFileExists($this->folderOf($game->activeVersion).'/index.html');
        $this->get('/admin/games/all?status=deleted')->assertSee('Dots')->assertSee('1 game found');
        $this->get('/admin/games/dots')->assertOk()->assertSee('This game was deleted');
        $this->patch('/admin/games/dots/publish')->assertNotFound();
        // the code of a deleted game is not given to another one
        $this->post('/admin/games', $this->form())->assertRedirect('/admin/games/dots-2');
        $this->patch('/admin/games/dots/restore')->assertSessionHas('status');
        $this->assertSame(GameStatus::Unpublished, $this->statusOf('dots'));

        // the database itself refuses to lose a game that players have played
        $this->expectException(QueryException::class);
        DB::table('games')->where('code', 'dots')->delete();
    }

    public function test_publishing_needs_the_files(): void
    {
        $game = $this->uploaded();
        unlink($this->folderOf($game->activeVersion).'/index.html');
        $this->actingAs($this->admin())->patch('/admin/games/dots/publish')->assertSessionHas('error', fn ($text) => str_contains($text, 'a validated ZIP file'));
        $this->assertSame(GameStatus::Ready, $this->statusOf('dots'));
    }

    public static function badAddresses(): array
    {
        return array_map(fn ($url) => [$url], [
            'http://play.gamesite.com/a', 'javascript:alert(1)', 'data:text/html,x', '//play.gamesite.com/a', 'play.gamesite.com', 'https://127.0.0.1/a', 'https://localhost/a', 'https://10.0.0.5/a', 'https://[::1]/a',
            'https://2130706433/', 'https://intranet/a', 'https://router.local/a', 'https://play.gamesite.com:8443/a', 'https://user:pw@play.gamesite.com/a', 'https://play.gamesite.com@evil.com/a',
            'https://evil.com/play.gamesite.com', 'https://play.gamesite.com.evil.com/', 'https://sub.play.gamesite.com/', 'https://gamesite.com/', "https://play.gamesite.com/a\nb", 'https://play.gamesite.com\\@evil.com/', 'https://off.gamesite.com/',
        ]);
    }

    #[DataProvider('badAddresses')]
    public function test_only_https_addresses_of_approved_websites_are_accepted(string $url): void
    {
        $this->website();
        $this->website('off.gamesite.com')->update(['is_active' => false]);
        $this->actingAs($this->admin())->post('/admin/games', $this->form($this->external(['external_url' => $url])))->assertSessionHasErrors('external_url');
        $this->assertSame(24, Game::count());
    }

    public function test_an_external_game_needs_to_be_seen_before_publication(): void
    {
        $website = $this->website();
        $this->actingAs($this->admin());
        $this->post('/admin/games', $this->form($this->external(['embed_title' => 'Far frame'])))->assertSessionHasNoErrors();
        $this->patch('/admin/games/far-game/publish')->assertSessionHas('error', fn ($text) => str_contains($text, 'your confirmation in the preview'));
        $page = $this->get('/admin/games/far-game/preview')->assertOk()->assertSee('src="https://play.gamesite.com/far/"', false)->assertSee('sandbox="allow-scripts allow-same-origin"', false)->assertSee('does not allow to be shown inside other pages');
        $this->assertSame("frame-src 'self' https://play.gamesite.com", $page->headers->get('Content-Security-Policy'));
        $this->patch('/admin/games/far-game/publish', ['seen' => 1])->assertSessionHas('status');

        // another address has to be seen again
        $edit = ['source' => null, 'cover' => null, 'external_url' => 'https://play.gamesite.com/other/'];
        $this->put('/admin/games/far-game', $this->form($edit + $this->external()))->assertSessionHas('error');
        $this->patch('/admin/games/far-game/unpublish');
        $this->put('/admin/games/far-game', $this->form($edit + $this->external()))->assertSessionHasNoErrors();
        $this->assertSame(['https://play.gamesite.com/other/', null], [Game::find('far-game')->external_url, Game::find('far-game')->embed_checked_at]);
        $this->assertDatabaseHas('admin_activity_logs', ['action' => 'game.url', 'subject_code' => 'far-game']);
        $this->assertSame(1, $website->games()->count());
    }

    public function test_approved_websites(): void
    {
        $this->actingAs($this->admin());
        foreach (['localhost', '127.0.0.1', 'intranet', 'a b.com', 'http://play.gamesite.com', 'games.local', '*.gamesite.com'] as $bad) {
            $this->post('/admin/games/websites', ['name' => 'Bad', 'domain' => $bad, 'is_active' => 1])->assertSessionHasErrors('domain');
        }
        $this->post('/admin/games/websites', ['name' => 'Good', 'domain' => 'https://Play.Gamesite.com/some/page', 'is_active' => 1])->assertSessionHasNoErrors();
        $website = GameProvider::sole();
        $this->assertSame(['play.gamesite.com', true], [$website->domain, $website->is_active]);
        $this->post('/admin/games/websites', ['name' => 'Again', 'domain' => 'play.gamesite.com'])->assertSessionHasErrors('domain');
        $this->post('/admin/games', $this->form($this->external()));
        $this->put("/admin/games/websites/$website->id", ['name' => 'Good'])->assertSessionHasNoErrors();
        $this->assertFalse($website->fresh()->is_active);
        $this->get('/admin/games/far-game')->assertSee('switched off');
        $this->delete("/admin/games/websites/$website->id")->assertSessionHas('error');
        $other = $this->website('other.gamesite.com');
        $this->delete("/admin/games/websites/$other->id")->assertSessionHas('status');
        $this->assertSame(['game-provider.create', 'game-provider.update', 'game-provider.delete'], AdminActivityLog::where('action', 'like', 'game-provider%')->orderBy('id')->pluck('action')->all());
    }

    public function test_categories(): void
    {
        $this->actingAs($this->admin(RoleName::Admin));
        $this->get('/admin/games/categories')->assertOk()->assertSee('Relaxation')->assertSee('Educational');
        $this->post('/admin/games/categories', ['name' => 'Word games'])->assertSessionHasNoErrors();
        foreach (['Puzzle', 'All', '<b>', 'x'] as $bad) {
            $this->post('/admin/games/categories', ['name' => $bad])->assertSessionHasErrors('name');
        }
        $puzzle = GameCategory::where('name', 'Puzzle')->sole();
        $count = Game::where('category', 'Puzzle')->count();
        $this->put("/admin/games/categories/$puzzle->id", ['name' => 'Brain games'])->assertSessionHasNoErrors();
        $this->assertSame([0, $count], [Game::where('category', 'Puzzle')->count(), Game::where('category', 'Brain games')->count()]);
        $this->delete("/admin/games/categories/$puzzle->id")->assertSessionHas('error');
        $word = GameCategory::where('name', 'Word games')->sole();
        $this->delete("/admin/games/categories/$word->id")->assertSessionHas('status');
        $this->assertNull($word->fresh());
        $this->assertSame(['game-category.create', 'game-category.update', 'game-category.delete'], AdminActivityLog::orderBy('id')->pluck('action')->all());
    }

    public function test_rewards_can_only_be_set_for_games_that_can_be_checked(): void
    {
        $this->uploaded();
        $this->actingAs($this->admin());
        $this->patch('/admin/games/2048/rewards', ['earns' => 1, 'xp' => 200, 'points' => 0])->assertSessionHasNoErrors()->assertSessionHas('status');
        $this->assertSame([200, 0], GameManager::amounts(Game::find('2048')));
        $this->patch('/admin/games/2048/rewards', ['earns' => 1, 'xp' => 150, 'points' => 75]);
        $this->assertSame([null, null, true], [Game::find('2048')->reward_xp, Game::find('2048')->reward_points, Game::find('2048')->earns_rewards]);
        foreach ([['xp' => 501, 'points' => 1], ['xp' => 0, 'points' => 1], ['xp' => 1, 'points' => 501], ['xp' => -5, 'points' => 1], ['xp' => 'a', 'points' => 1]] as $bad) {
            $this->patch('/admin/games/2048/rewards', ['earns' => 1] + $bad)->assertSessionHasErrors();
        }
        foreach (['snaker-io', 'dots'] as $code) {
            $this->patch("/admin/games/$code/rewards", ['earns' => 1, 'xp' => 150, 'points' => 75])->assertSessionHas('error', fn ($text) => str_contains($text, 'cannot check'));
            $this->assertFalse(Game::find($code)->earns_rewards);
        }
        // also not directly in the database
        foreach (['snaker-io', 'dots'] as $code) {
            try {
                DB::table('games')->where('code', $code)->update(['earns_rewards' => 1]);
                $this->fail('The database accepted rewards for '.$code);
            } catch (QueryException $e) {
                $this->assertStringContainsString('games_reward_check', $e->getMessage());
            }
        }
    }

    public function test_every_kind_of_action_has_a_label_and_the_log_holds_no_secrets(): void
    {
        $this->uploaded(published: true);
        $this->actingAs($this->admin())->get('/admin/games/dots/preview');
        $log = AdminActivityLog::pluck('description')->implode(' ');
        $this->assertStringNotContainsString('game-files', $log);
        $this->assertStringNotContainsString($this->gameFolder, $log);
        $this->assertStringNotContainsString(Game::find('dots')->activeVersion->folder, $log);
        $this->get('/admin/games/uploads')->assertDontSee(Game::find('dots')->activeVersion->folder);
    }
}
