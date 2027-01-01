<?php

namespace Tests\Feature\Admin;

use App\Enums\RoleName;
use App\Models\Admin;
use App\Models\Player;
use App\Services\Player\Accounts;
use App\Services\Player\DailyRewards;
use App\Services\Player\Progress;
use App\Support\Clock;
use Database\Seeders\CatalogueSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\AdminTestCase;

/** The section "Users": real figures, nothing private, and no way to change a player. */
class UserTest extends AdminTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CatalogueSeeder::class);
        $this->travelTo('2026-12-28 04:00:00'); // noon in Malaysia
    }

    private function as(RoleName $role): static
    {
        return $this->actingAs(Admin::factory()->withRole($role)->create());
    }

    private function player(string $name, int $xp = 0, int $points = 0, int $daysAgo = 0, bool $active = true): Player
    {
        $player = app(Accounts::class)->create(['username' => $name, 'email' => strtolower($name).'@mail.test', 'password' => 'Quiet-river-42']);
        DB::table('users')->where('id', $player->id)->update(['created_at' => Clock::stamp(now()->subDays($daysAgo)), 'is_active' => $active]);
        if ($xp || $points) {
            app(Progress::class)->reward($player->id, 'post:'.$name, 'post', 'Community post', $xp, $points);
        }

        return $player->fresh();
    }

    private function complete(Player $player, string $game, int $score, string $day): void
    {
        DB::table('game_completions')->insert(['user_id' => $player->id, 'event_no' => 1, 'game' => $game, 'score' => $score, 'seconds' => 60, 'result' => 'reward', 'source' => 'server', 'day' => $day, 'created_at' => "$day 03:00:00"]);
    }

    private function names(string $query = ''): array
    {
        return $this->get('/admin/users'.$query)->assertOk()->viewData('players')->pluck('username')->all();
    }

    public function test_only_administrators_with_the_permission_get_in(): void
    {
        $id = $this->player('Luna')->id;
        foreach (['/admin/users', "/admin/users/$id"] as $page) {
            $this->get($page)->assertRedirect('/admin/login');
            // a logged-in player is not an administrator
            $this->actingAs(Player::find($id), 'player')->get($page)->assertRedirect('/admin/login');
        }
        foreach ([[RoleName::SuperAdmin, 200], [RoleName::Admin, 200], [RoleName::Moderator, 403]] as [$role, $status]) {
            $this->as($role)->get('/admin/users')->assertStatus($status);
            $this->get("/admin/users/$id")->assertStatus($status);
        }
        $this->as(RoleName::Admin);
        $this->get('/admin/users/999999')->assertNotFound();
        $this->get('/admin/users/abc')->assertNotFound();
    }

    public function test_there_is_no_address_that_changes_a_player(): void
    {
        $routes = collect(Route::getRoutes()->getRoutes())->filter(fn ($route) => str_starts_with($route->uri(), 'admin/users'));
        $this->assertSame(['admin/users', 'admin/users/{player}'], $routes->map->uri()->values()->all());
        $this->assertSame([['GET', 'HEAD']], $routes->map->methods()->unique()->values()->all());

        $player = $this->player('Luna', 1250, 300);
        $before = DB::table('user_progress')->get()->toJson().DB::table('users')->get()->toJson().DB::table('reward_transactions')->get()->toJson();
        $this->as(RoleName::SuperAdmin);
        foreach (['post', 'put', 'patch', 'delete'] as $method) {
            $this->$method("/admin/users/$player->id", ['xp' => 9999, 'points' => 9999, 'is_active' => 0])->assertStatus(405);
        }
        $this->get('/admin/users?search=luna');
        $this->get("/admin/users/$player->id");
        $this->assertSame($before, DB::table('user_progress')->get()->toJson().DB::table('users')->get()->toJson().DB::table('reward_transactions')->get()->toJson());
    }

    public function test_the_list_shows_the_real_figures(): void
    {
        $luna = $this->player('Luna', 2350, 410, 3);
        $this->complete($luna, 'sudoku', 500, '2026-12-27');
        $this->complete($luna, 'sudoku', 700, '2026-12-28');
        $this->player('Milo', active: false);

        $page = $this->as(RoleName::Admin)->get('/admin/users')->assertOk()->assertSee('2 users registered');
        $page->assertSeeInOrder(['Milo', 'milo@mail.test', 'Player', '0', '0', '1', '0', 'Blocked', '28 Dec 2026', 'Luna', 'luna@mail.test', 'Player', '2,350', '410', '3', '2', 'Active', '25 Dec 2026', 'View details']);
        $row = $page->viewData('players')->firstWhere('username', 'Luna');
        $this->assertEquals([2350, 410, 3, 2], [$row->xp, $row->points, $row->level, $row->completions_count]);
        $this->assertArrayNotHasKey('password', $row->getAttributes());
    }

    public static function searches(): array
    {
        return [
            'name' => ['?search=LUN', ['Luna']],
            'email' => ['?search=milo%40mail', ['Milo']],
            'a wildcard is an ordinary character' => ['?search=%25', []],
            'underscore' => ['?search=_', ['Nova_1']],
            'active' => ['?status=active', ['Nova_1', 'Luna']],
            'blocked' => ['?status=blocked', ['Milo']],
            'role' => ['?role=player', ['Milo', 'Nova_1', 'Luna']],
            'combined' => ['?search=mail.test&status=active&sort=name', ['Luna', 'Nova_1']],
            'most XP' => ['?sort=xp', ['Luna', 'Milo', 'Nova_1']],
            'least XP' => ['?sort=xp-low', ['Nova_1', 'Milo', 'Luna']],
            'most points' => ['?sort=points', ['Milo', 'Luna', 'Nova_1']],
            'fewest points' => ['?sort=points-low', ['Nova_1', 'Luna', 'Milo']],
            'oldest' => ['?sort=oldest', ['Luna', 'Nova_1', 'Milo']],
            'newest' => ['?sort=newest', ['Milo', 'Nova_1', 'Luna']],
            'unusable values are ignored' => ['?sort=password&status=x&role=Super+Admin&search[]=a', ['Milo', 'Nova_1', 'Luna']],
        ];
    }

    #[DataProvider('searches')]
    public function test_search_filters_and_order(string $query, array $expected): void
    {
        $this->player('Luna', 900, 50, 9);
        $this->player('Nova_1', 0, 0, 5);
        $this->player('Milo', 400, 80, 1, false);
        $this->as(RoleName::SuperAdmin);
        $this->assertSame($expected, $this->names($query));
    }

    public function test_the_pages_keep_the_filters(): void
    {
        foreach (range(1, 17) as $i) {
            $this->player(sprintf('Tester%02d', $i));
        }
        $this->player('Other');
        $this->as(RoleName::Admin);
        $this->assertCount(15, $this->names('?search=tester&sort=name'));
        $this->assertSame(['Tester16', 'Tester17'], $this->names('?search=tester&sort=name&page=2'));
        $this->get('/admin/users?search=tester&sort=name')->assertSee('search=tester&amp;sort=name&amp;page=2', false)->assertSee('17 users found');
        $this->get('/admin/users?search=nobody')->assertSee('No user matches your search.');
    }

    public function test_the_page_of_a_player_matches_the_records(): void
    {
        $player = $this->player('Luna');
        $progress = app(Progress::class);
        $progress->reward($player->id, 'game:sudoku:2026-12-28', 'game', 'Finished Sudoku', 1150, 675);
        $quest = DB::table('challenges')->where('metric', 'mood')->first();
        app(DailyRewards::class)->mood($player, 'Relaxed');
        app(DailyRewards::class)->claim($player, $quest->code);
        $badge = DB::table('vault_items')->orderBy('cost')->first();
        app(DailyRewards::class)->collect($player, (int) $badge->id);
        $this->complete($player, 'sudoku', 700, '2026-12-28');
        $xp = 1150 + config('playsphere.mood_xp') + $quest->xp;
        $has = DB::table('user_progress')->where('user_id', $player->id)->first();
        $this->assertSame([$xp, 675 - $badge->cost], [$has->xp, $has->points]);

        $page = $this->as(RoleName::SuperAdmin)->get("/admin/users/$player->id")->assertOk();
        $data = $page->viewData('data');
        $this->assertSame([$xp, 675 - $badge->cost, $has->level, $xp, 675, (int) $badge->cost, true, 1, 1, 1],
            array_map(fn (string $key) => $data[$key], ['xp', 'points', 'level', 'earnedXp', 'earnedPoints', 'spentPoints', 'balanced', 'completed', 'claimed', 'badges']));
        $this->assertSame([$quest->title], collect($data['challenges'])->where('claimed', true)->pluck('title')->all());
        $this->assertSame(DB::table('user_achievements')->where('user_id', $player->id)->count(), collect($data['achievements'])->where('earned', true)->count());
        $this->assertSame(['counts' => ['Relaxed' => 1], 'total' => 1, 'latest' => '2026-12-28'], $data['moods']);
        $page->assertSee(number_format($xp))->assertSee('luna@mail.test')->assertSee('Finished Sudoku')->assertSee('Daily mood check-in')->assertSee('Unlocked '.$badge->name)
            ->assertSee('The balance matches the reward history.')->assertSee('-'.$badge->cost);
    }

    public function test_a_difference_between_balance_and_history_is_shown(): void
    {
        $player = $this->player('Luna', 100, 10);
        DB::table('user_progress')->where('user_id', $player->id)->update(['points' => 11]);
        $this->as(RoleName::Admin)->get("/admin/users/$player->id")->assertSee('The balance differs from the reward history.');
    }

    public function test_a_new_player_without_any_record_has_a_page(): void
    {
        $id = $this->player('Luna')->id;
        $this->as(RoleName::SuperAdmin)->get("/admin/users/$id")->assertOk()->assertSee('No game finished yet.')->assertSee('No reward yet.')->assertSee('No check-in yet.');
    }

    public function test_private_data_stays_private(): void
    {
        $player = $this->player('Luna', 100);
        DB::table('user_profiles')->where('user_id', $player->id)->update(['full_name' => 'Private Name', 'birth_date' => '2001-02-03']);
        app(DailyRewards::class)->mood($player, 'Stressed');
        $secrets = [DB::table('users')->where('id', $player->id)->value('password'), $player->public_id, 'Private Name', '2001-02-03', '3 Feb 2001'];

        foreach ([RoleName::SuperAdmin, RoleName::Admin] as $role) {
            $this->as($role);
            foreach (['/admin/users', "/admin/users/$player->id", '/admin/dashboard'] as $url) {
                $page = $this->get($url)->assertOk();
                foreach ($secrets as $secret) {
                    $page->assertDontSee($secret);
                }
            }
            // moods only for Super Admins
            $page = $this->get("/admin/users/$player->id");
            $role === RoleName::SuperAdmin ? $page->assertSee('Stressed') : $page->assertDontSee('Stressed')->assertDontSee('Mood check-ins');
        }

        // a Moderator sees nothing about players, on the dashboard either
        $this->as(RoleName::Moderator)->get('/admin/dashboard')->assertOk()->assertDontSee('Luna')->assertDontSee('Registered players')->assertDontSee('System summary');
    }

    public function test_the_dashboard_counts_players_and_games(): void
    {
        $this->player('Luna', 500, 0, 2);
        $this->player('Milo', 0, 0, 1, false);
        foreach ([RoleName::SuperAdmin, RoleName::Admin] as $role) {
            $page = $this->as($role)->get('/admin/dashboard')->assertOk()->assertSeeInOrder(['New players', 'Milo', 'Luna', 'System summary']);
            $this->assertSame(['total' => 2, 'active' => 1], $page->viewData('players'));
            $this->assertSame(['total' => 24, 'published' => 24], $page->viewData('games'));
            $this->assertSame(500, $page->viewData('summary')['XP earned by players']);
        }
    }
}
