<?php

namespace Tests\Feature\Player;

use App\Models\Admin;
use App\Models\Player;
use App\Support\Login;
use Database\Factories\AdminFactory;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\PlayerTestCase;

class AccountTest extends PlayerTestCase
{
    private function form(array $changes = []): array
    {
        return $changes + ['username' => 'Luna.Fox', 'email' => 'luna@example.test', 'password' => self::PASSWORD, 'confirm' => self::PASSWORD];
    }

    public function test_a_new_player_starts_with_nothing_and_is_logged_in(): void
    {
        $before = session()->getId();
        $this->api('auth/register', $this->form())->assertOk()->assertExactJson(['ok' => true]);
        $player = Player::sole();
        $this->assertAuthenticatedAs($player, 'player');
        $this->assertGuest('admin');
        $this->assertNotSame($before, session()->getId());
        $this->assertTrue(Hash::check(self::PASSWORD, $player->password));

        $state = $this->getJson('/api/state')->assertOk()->json('state');
        $this->assertSame(['xp' => 0, 'points' => 0, 'rankedXp' => 0, 'level' => 1, 'games' => 0, 'distinct' => 0, 'opened' => 0, 'quests' => 0], $state['totals']);
        $this->assertSame(['brakk', [], [], []], [$state['hero'], $state['ledger'], $state['seen'], $state['moods']]);
    }

    public static function invalid(): array
    {
        return [
            'no name' => [['username' => ''], 'username'],
            'short name' => [['username' => 'ab'], 'username'],
            'long name' => [['username' => str_repeat('a', 17)], 'username'],
            'markup' => [['username' => '<b>x</b>'], 'username'],
            'dot at the end' => [['username' => 'luna.'], 'username'],
            'reserved' => [['username' => 'Play.Sphere'], 'username'],
            'name of a demo profile' => [['username' => 'LunaVale'], 'username'],
            'no email' => [['email' => ''], 'email'],
            'wrong email' => [['email' => 'luna@'], 'email'],
            'email as list' => [['email' => ['a@example.test']], 'email'],
            'short password' => [['password' => 'abc123', 'confirm' => 'abc123'], 'password'],
            'only letters' => [['password' => 'onlyletters', 'confirm' => 'onlyletters'], 'password'],
            'weak password' => [['password' => 'Password123', 'confirm' => 'Password123'], 'password'],
            'password is the name' => [['username' => 'lunafox99', 'password' => 'LunaFox99', 'confirm' => 'LunaFox99'], 'password'],
            'too long for bcrypt' => [['password' => str_repeat('a1', 37), 'confirm' => str_repeat('a1', 37)], 'password'],
            'different repeat' => [['confirm' => 'x'], 'confirm'],
            'no repeat' => [['confirm' => null], 'confirm'],
        ];
    }

    #[DataProvider('invalid')]
    public function test_invalid_registrations_are_refused(array $changes, string $field): void
    {
        $answer = $this->api('auth/register', $this->form($changes))->assertStatus(422)->assertJson(['ok' => false, 'error' => 'invalid']);
        $this->assertSame([$field], array_keys($answer->json('fields')));
        $this->assertIsString($answer->json("fields.$field"));
        $this->assertSame(0, Player::count());
        $this->assertGuest('player');
    }

    public function test_names_and_emails_are_unique_whatever_the_case(): void
    {
        $this->player('Luna.Fox');
        $this->api('auth/register', $this->form(['username' => 'LUNA.FOX', 'email' => 'other@example.test']))->assertStatus(409)->assertJsonPath('fields.username', 'This username is already taken.');
        $this->api('auth/register', $this->form(['username' => 'Other', 'email' => 'LUNA.fox@Example.test']))->assertStatus(409)->assertJsonPath('error', 'taken')
            ->assertJsonStructure(['fields' => ['email']]);
        // similar, but not the same
        $this->api('auth/register', $this->form(['username' => 'Luna-Fox']))->assertOk();
    }

    public function test_a_player_can_log_in_with_name_or_email_and_log_out(): void
    {
        $player = $this->player('Luna');

        foreach (['luna', ' LUNA ', 'Luna@Example.test'] as $who) {
            $this->api('auth/login', ['login' => $who, 'password' => self::PASSWORD])->assertOk();
            $this->assertAuthenticatedAs($player, 'player');
            $this->api('auth/logout')->assertOk();
            $this->assertGuest('player');
            $this->getJson('/api/state')->assertUnauthorized()->assertJson(['error' => 'login_required']);
        }
    }

    public function test_every_failed_login_gives_the_same_answer(): void
    {
        $this->player('Luna');
        $blocked = $this->player('Blocked');
        $blocked->forceFill(['is_active' => false])->save();
        $answers = [];

        foreach ([['Luna', 'wrong'], ['Nobody', 'wrong'], ['nobody@example.test', self::PASSWORD], ['Blocked', self::PASSWORD], ["' OR 1=1 --", 'x'], ['Luna', str_repeat('x', 200)]] as [$who, $password]) {
            $answers[] = $this->api('auth/login', ['login' => $who, 'password' => $password])->assertUnauthorized()->getContent();
        }

        $this->assertCount(1, array_unique($answers));
        $this->api('auth/login', ['login' => ['Luna'], 'password' => ['x']])->assertStatus(422);
        $this->assertGuest('player');
    }

    public function test_repeated_failures_are_stopped_for_15_minutes(): void
    {
        $this->player('Luna');

        for ($i = 0; $i < 5; $i++) {
            $this->api('auth/login', ['login' => 'Luna', 'password' => 'wrong'])->assertUnauthorized();
        }

        $this->api('auth/login', ['login' => 'LUNA', 'password' => self::PASSWORD])->assertStatus(429)->assertJson(['error' => 'rate_limited']);
        $this->travel(901)->seconds();
        $this->api('auth/login', ['login' => 'Luna', 'password' => self::PASSWORD])->assertOk();
    }

    public function test_an_account_that_is_disabled_is_logged_out(): void
    {
        $player = $this->player();
        $this->as($player)->getJson('/api/state')->assertOk();
        $player->forceFill(['is_active' => false])->save();
        $this->app['auth']->forgetGuards();
        $this->getJson('/api/state')->assertUnauthorized();
    }

    public function test_a_changed_password_logs_out_other_devices_but_not_this_one(): void
    {
        $player = $this->player();
        $this->as($player)->getJson('/api/state')->assertOk();
        $other = session()->all();

        $this->as($player);
        $this->api('auth/password', ['current' => 'wrong', 'password' => 'New-river-43', 'confirm' => 'New-river-43'])->assertStatus(422)->assertJsonPath('fields.current', 'This is not your current password.');
        $this->api('auth/password', ['current' => self::PASSWORD, 'password' => 'short', 'confirm' => 'short'])->assertStatus(422)->assertJsonStructure(['fields' => ['password']]);
        $this->api('auth/password', ['current' => self::PASSWORD, 'password' => 'New-river-43', 'confirm' => 'New-river-43'])
            ->assertOk()->assertJson(['page' => session(Login::PAGE), 'csrf' => csrf_token()]);
        $this->getJson('/api/state')->assertOk();
        $this->assertTrue(Hash::check('New-river-43', $player->fresh()->password));

        $this->flushSession();
        $this->app['auth']->forgetGuards();
        $this->withSession($other)->getJson('/api/state')->assertUnauthorized();
    }

    public function test_player_and_admin_logins_do_not_touch_each_other(): void
    {
        $player = $this->player();
        $admin = Admin::factory()->create();
        $this->as($player);
        // a player is not an administrator
        $this->get('/admin/dashboard')->assertRedirect('/admin/login');

        $this->post('/admin/login', ['email' => $admin->email, 'password' => AdminFactory::PASSWORD])->assertRedirect('/admin/dashboard');
        $this->get('/admin/dashboard')->assertOk();
        // the open page of the player still works after the admin login
        $this->api('mood/log', ['mood' => 'Happy'])->assertOk();

        $this->api('auth/logout')->assertOk();
        $this->app['auth']->forgetGuards();
        $this->get('/admin/dashboard')->assertOk();
        // an administrator is not a player
        $this->getJson('/api/state')->assertUnauthorized();

        $this->as($player);
        $this->post('/admin/logout')->assertRedirect('/admin/login');
        $this->app['auth']->forgetGuards();
        $this->getJson('/api/state')->assertOk();
    }

    public function test_an_admin_account_cannot_log_in_as_a_player(): void
    {
        $admin = Admin::factory()->create();
        $this->api('auth/login', ['login' => $admin->email, 'password' => AdminFactory::PASSWORD])->assertUnauthorized();
        $player = $this->player();
        $this->post('/admin/login', ['email' => $player->email, 'password' => self::PASSWORD])->assertSessionHasErrors('email');
        $this->assertGuest('admin');
    }

    public function test_every_private_address_needs_a_login(): void
    {
        $public = ['api/auth/register', 'api/auth/login', 'api/community/list', 'api/leaderboard'];
        $private = collect(Route::getRoutes())->filter(fn ($route) => str_starts_with($route->uri(), 'api/') && ! in_array($route->uri(), $public));
        $this->assertCount(23, $private);

        foreach ($private as $route) {
            $answer = in_array('GET', $route->methods()) ? $this->getJson('/'.$route->uri()) : $this->api(substr($route->uri(), 4));
            $answer->assertUnauthorized()->assertJson(['ok' => false, 'error' => 'login_required']);
        }
    }

    public function test_a_page_from_before_the_login_cannot_write_into_the_account(): void
    {
        $this->as($this->player('First'));
        $old = session('player_page');
        $second = $this->player('Second');
        $this->as($second);
        $this->api('mood/log', ['mood' => 'Happy'], ['X-PlaySphere-Page' => $old])->assertForbidden()->assertJson(['error' => 'stale_page']);
        $this->api('mood/log', ['mood' => 'Happy'], ['X-PlaySphere-Page' => ''])->assertForbidden();
        $this->assertSame(0, DB::table('mood_entries')->count());
    }

    public function test_requests_from_other_websites_and_plain_forms_are_refused(): void
    {
        $this->as($this->player());
        $page = ['X-PlaySphere-Page' => session('player_page')];
        $this->post('/api/mood/log', ['mood' => 'Happy'], $page + self::HEADERS)->assertForbidden();
        $this->postJson('/api/mood/log', ['mood' => 'Happy'], $page)->assertForbidden();

        // Laravel skips its own check in tests, so it is switched on here
        $this->app['env'] = 'local';
        $this->api('mood/log', ['mood' => 'Happy'], ['Sec-Fetch-Site' => 'cross-site'])->assertForbidden()->assertJson(['error' => 'stale_page']);
        $this->api('mood/log', ['mood' => 'Happy'])->assertOk();
    }

    public function test_unknown_addresses_and_methods_get_an_answer_the_pages_understand(): void
    {
        $this->getJson('/api/nothing')->assertNotFound()->assertJson(['ok' => false, 'error' => 'not_found']);
        $this->getJson('/api/auth/login')->assertStatus(405)->assertJson(['ok' => false, 'error' => 'method']);
    }

    public function test_answers_never_contain_the_password_or_the_account_number(): void
    {
        $player = $this->player();
        $content = $this->as($player)->getJson('/api/state')->getContent();
        $this->assertStringNotContainsString('$2y$', $content);
        $this->assertStringNotContainsString('user_id', $content);
        $this->assertArrayNotHasKey('password', $player->toArray());
    }

    public function test_the_current_password_cannot_be_guessed_again_and_again(): void
    {
        $this->as($this->player());
        for ($i = 0; $i < 10; $i++) {
            $this->api('auth/password', ['current' => 'wrong', 'password' => 'New-river-43', 'confirm' => 'New-river-43'])->assertStatus(422);
        }

        $right = ['current' => self::PASSWORD, 'password' => 'New-river-43', 'confirm' => 'New-river-43'];
        $this->api('auth/password', $right)->assertStatus(429)->assertJson(['error' => 'rate_limited']);
        $this->travel(901)->seconds();
        $this->api('auth/password', $right)->assertOk();
    }

    public function test_a_password_change_ends_only_the_login_of_that_side_on_other_devices(): void
    {
        $player = $this->player();
        $admin = Admin::factory()->create();
        $this->as($player);
        $this->post('/admin/login', ['email' => $admin->email, 'password' => AdminFactory::PASSWORD])->assertRedirect('/admin/dashboard');
        $this->get('/admin/dashboard')->assertOk();
        $this->getJson('/api/state')->assertOk();

        // the same browser session after the password was changed somewhere else
        $player->forceFill(['password' => 'New-river-43'])->save();
        $this->app['auth']->forgetGuards();
        $this->getJson('/api/state')->assertUnauthorized();
        $this->app['auth']->forgetGuards();
        $this->get('/admin/dashboard')->assertOk();
        $this->app['auth']->forgetGuards();
        $this->get('/')->assertOk();
    }
}
