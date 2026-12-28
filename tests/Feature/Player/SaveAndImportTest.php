<?php

namespace Tests\Feature\Player;

use App\Support\Clock;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Tests\PlayerTestCase;

class SaveAndImportTest extends PlayerTestCase
{
    private const GUEST = '0123456789abcdef0123456789abcdef';

    public function test_a_saved_game_comes_back_exactly_as_it_was(): void
    {
        $this->as($this->player());
        [$key] = config('game_saves.keys.sudoku');
        // spaces and empty texts belong to the save and must not be changed on the way
        $data = [$key => '  {"a":"ü 🎮"}  '];
        $this->api('saves/store', ['game' => 'sudoku', 'rev' => 0, 'data' => $data])->assertOk()->assertJson(['rev' => 1]);
        $this->api('saves/store', ['game' => 'sudoku', 'rev' => 0, 'data' => $data])->assertJson(['rev' => 1]);
        $this->assertSame($data, $this->getJson('/api/saves/load?game=sudoku')->json('saves.sudoku.data'));
        $this->assertSame(['rev' => 0, 'data' => []], $this->getJson('/api/saves/load?game=sudoku')->json('saves._shared'));
        $this->api('saves/store', ['game' => 'sudoku', 'rev' => 1, 'data' => [$key => '']])->assertJson(['rev' => 2]);
        $this->assertSame([$key => ''], $this->getJson('/api/saves/load?game=sudoku')->json('saves.sudoku.data'));
    }

    public function test_a_newer_save_is_never_overwritten(): void
    {
        $this->as($this->player());
        [$key] = config('game_saves.keys.sudoku');
        $this->api('saves/store', ['game' => 'sudoku', 'rev' => 0, 'data' => [$key => 'first']]);
        $this->api('saves/store', ['game' => 'sudoku', 'rev' => 0, 'data' => [$key => 'late']])->assertStatus(409)->assertJson(['error' => 'conflict', 'rev' => 1]);
        $this->assertSame('first', $this->getJson('/api/saves/load?game=sudoku')->json("saves.sudoku.data.$key"));
    }

    public function test_saves_with_other_content_are_refused(): void
    {
        $this->as($this->player());
        [$key] = config('game_saves.keys.sudoku');
        $try = fn (mixed $data, string $game = 'sudoku', mixed $rev = 0) => $this->api('saves/store', ['game' => $game, 'rev' => $rev, 'data' => $data]);
        $try(['ps_state2' => 'x'])->assertStatus(422)->assertJson(['error' => 'bad_save']);
        $try([$key => 5])->assertStatus(422);
        $try('text')->assertStatus(422);
        $try([$key => str_repeat('a', 262144)])->assertStatus(413);
        $try([$key => 'x'], 'nothing')->assertNotFound();
        $try([$key => 'x'], 'sudoku', '0')->assertStatus(422);
        $this->getJson('/api/saves/load?game[]=sudoku')->assertNotFound();
        $this->assertSame(0, DB::table('user_game_saves')->count());
    }

    private function guest(array $changes = []): array
    {
        $day = Clock::day(now()->subDays(3));
        $ts = now()->subDays(3)->getTimestampMs();
        $entry = fn (string $id, int $xp = 99999) => ['id' => $id, 'label' => 'x', 'xp' => $xp, 'pts' => 99999, 'day' => $day, 'ts' => $ts];

        return $changes + ['guestId' => self::GUEST, 'hero' => 'nyx', 'saves' => ['sudoku' => [config('game_saves.keys.sudoku')[0] => 'guest'], '2048' => ['bad' => 1]], 'state' => [
            'ledger' => [$entry("game:2048:$day"), $entry("game:2048:$day"), $entry("quest:morning:$day"), $entry("mood:$day"), $entry("post:$day"),
                $entry("game:snaker-io:$day"), $entry("game:fake:$day"), $entry('game:sudoku:2999-01-01'), $entry('game:sudoku:2020-01-01'), $entry('vault:8'), $entry('vault:99')],
            'sessions' => [['game' => '2048', 'day' => $day, 'ts' => $ts, 'score' => 20000, 'secs' => 50, 'r' => 'reward'], ['game' => 'fake', 'day' => $day]],
            'moods' => [['day' => $day, 'mood' => 'Happy', 'score' => 1, 'ts' => $ts], ['day' => $day, 'mood' => 'Angry']],
            'seen' => ['Champion', 'Fake'], 'looks' => ['nyx' => ['aura' => 'frost', 'realm' => 'none'], 'hack' => []],
            'bio' => 'Guest bio', 'profile' => ['name' => 'Guest', 'dob' => '2000-01-01'], 'set' => ['theme' => 'light'],
        ]];
    }

    public function test_the_preview_shows_exact_numbers_and_changes_nothing(): void
    {
        $this->as($player = $this->player());
        $tables = ['reward_transactions', 'game_completions', 'mood_entries', 'guest_imports', 'user_game_saves', 'user_achievements', 'activity_log'];
        $count = fn () => array_map(fn ($t) => DB::table($t)->count(), $tables);
        $before = $count();
        $preview = $this->api('import/preview', $this->guest())->assertOk()->json('summary');
        // 150 game + 100 challenge + 50 mood + 30 post: worked out by the server, not taken from the browser
        $this->assertSame([330, 75, 4, 1, 1, 0, 1], [$preview['xp'], $preview['points'], $preview['rewards'], $preview['games'], $preview['moods'], $preview['badges'], $preview['saves']]);
        $this->assertSame($before, $count());
        $this->assertSame(0, $this->progress($player)->xp);

        $this->assertSame($preview, $this->api('import/run', $this->guest())->assertOk()->json('summary'));
        $this->assertSame([330, 75, 0], [$this->progress($player)->xp, $this->progress($player)->points, $this->progress($player)->ranked_xp]);
        $this->assertBalanced($player);
        $state = $this->getJson('/api/state')->json('state');
        $this->assertSame(['nyx', 'frost', 'Guest bio', 'light', true], [$state['hero'], $state['loadout']['aura'], $state['bio'], $state['set']['theme'], $state['imported']]);
        $this->assertSame('guest', $this->getJson('/api/saves/load?game=sudoku')->json('saves.sudoku.data.'.config('game_saves.keys.sudoku')[0]));
    }

    public function test_guest_progress_is_added_only_once(): void
    {
        $this->as($first = $this->player('First'));
        $this->api('import/run', $this->guest())->assertOk();
        $this->api('import/run', $this->guest())->assertStatus(409)->assertJson(['error' => 'imported']);
        $this->api('import/run', $this->guest(['guestId' => str_repeat('f', 32)]))->assertStatus(409);
        $this->as($this->player('Second'));
        $this->api('import/preview', $this->guest())->assertStatus(409);
        $this->assertSame(330, $this->progress($first)->xp);
    }

    public function test_a_day_cannot_hold_more_than_six_imported_games_and_own_choices_win(): void
    {
        $this->as($player = $this->player());
        $this->api('avatar/save', ['hero' => 'ignis']);
        $this->api('profile/save', ['username' => 'Tester', 'bio' => 'My bio']);
        $day = Clock::day(now()->subDay());
        $games = DB::table('games')->where('earns_rewards', true)->limit(8)->pluck('code');
        $state = ['ledger' => $games->map(fn ($g) => ['id' => "game:$g:$day", 'ts' => 0])->all(), 'bio' => 'Guest bio', 'looks' => ['nyx' => []]];
        $this->assertSame(900, $this->api('import/run', $this->guest(['state' => $state, 'saves' => []]))->assertOk()->json('summary.xp'));
        $state = $this->getJson('/api/state')->json('state');
        $this->assertSame(['ignis', 'My bio'], [$state['hero'], $state['bio']]);
        $this->assertBalanced($player);
    }

    public function test_damaged_guest_data_is_refused_or_skipped(): void
    {
        $this->as($this->player());
        $this->api('import/run', ['guestId' => 'x', 'state' => []])->assertStatus(422);
        $this->api('import/run', ['guestId' => self::GUEST, 'state' => 'x'])->assertStatus(422);
        $strange = ['ledger' => 'x', 'sessions' => [5, null, ['game' => []]], 'moods' => [['mood' => [], 'day' => []]], 'acts' => 5, 'seen' => [[], 5], 'achAt' => 'x', 'looks' => ['nyx' => 5], 'profile' => 'x', 'log' => [5], 'set' => 'x', 'goals' => 5];
        $this->api('import/run', ['guestId' => self::GUEST, 'state' => $strange, 'saves' => 'x', 'hero' => []])->assertOk()->assertJsonPath('summary.xp', 0);
    }

    public function test_there_is_no_address_that_takes_xp_from_the_browser(): void
    {
        $this->as($player = $this->player());

        foreach (collect(Route::getRoutes())->map->uri()->filter(fn ($uri) => str_starts_with($uri, 'api/') && ! str_contains($uri, 'auth/')) as $uri) {
            $this->api(substr($uri, 4), ['xp' => 500, 'points' => 500, 'pts' => 500, 'level' => 9, 'totals' => ['xp' => 500]]);
        }
        $this->assertSame([0, 0], [$this->progress($player)->xp, $this->progress($player)->points]);
    }
}
