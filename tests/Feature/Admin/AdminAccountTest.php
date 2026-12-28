<?php

namespace Tests\Feature\Admin;

use App\Enums\RoleName;
use App\Models\Admin;
use App\Models\AdminActivityLog;
use App\Models\Article;
use App\Services\AdminAccounts;
use Database\Factories\AdminFactory;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\AdminTestCase;

class AdminAccountTest extends AdminTestCase
{
    private const NEW_PASSWORD = 'Another-password-2';

    private function account(RoleName $role): Admin
    {
        // read again, so every column is present like in a real request
        return Admin::factory()->withRole($role)->create()->fresh();
    }

    private function superAdmin(): Admin
    {
        $admin = $this->account(RoleName::SuperAdmin);
        $this->actingAs($admin);

        return $admin;
    }

    private function form(array $changes = []): array
    {
        return $changes + ['name' => 'New Person', 'email' => 'New.Person@example.test', 'role' => 'Moderator', 'status' => 'active',
            'password' => self::NEW_PASSWORD, 'password_confirmation' => self::NEW_PASSWORD];
    }

    public function test_a_super_admin_can_create_view_and_edit_an_account_that_can_log_in(): void
    {
        $this->account(RoleName::Admin);
        $this->superAdmin();
        $this->account(RoleName::Moderator);
        $this->get('/admin/admins/create')->assertOk()->assertDontSee('value="Super Admin"', false);
        $this->post('/admin/admins', $this->form())->assertSessionHasNoErrors();
        $new = Admin::where('email', 'new.person@example.test')->firstOrFail();
        $this->assertTrue($new->is_active && $new->hasRole(RoleName::Moderator) && Hash::check(self::NEW_PASSWORD, $new->password));

        $this->get('/admin/admins')->assertOk()->assertSee('New Person');
        $this->get("/admin/admins/$new->id")->assertOk()->assertSee('new.person@example.test');
        $this->get("/admin/admins/$new->id/edit")->assertOk()->assertSee('value="New Person"', false);
        $this->put("/admin/admins/$new->id", ['name' => 'Changed', 'email' => $new->email, 'role' => 'Admin'])->assertRedirect("/admin/admins/$new->id");
        $this->assertTrue($new->fresh()->name === 'Changed' && $new->fresh()->hasRole(RoleName::Admin));

        // saving without a change is not an account change
        $this->put("/admin/admins/$new->id", ['name' => 'Changed', 'email' => $new->email, 'role' => 'Admin']);
        $this->assertSame(['admin.create', 'admin.update'], AdminActivityLog::orderBy('id')->pluck('action')->all());

        $this->post('/admin/logout');
        $this->post('/admin/login', ['email' => 'new.person@example.test', 'password' => self::NEW_PASSWORD])->assertRedirect('/admin/dashboard');
        $this->assertAuthenticatedAs($new);
    }

    public static function invalid(): array
    {
        return [
            'no name' => [['name' => ''], 'name'],
            'no email' => [['email' => ''], 'email'],
            'wrong email' => [['email' => 'x'], 'email'],
            'used email, other letters' => [['email' => 'TAKEN@example.test'], 'email'],
            'no role' => [['role' => ''], 'role'],
            'super admin role' => [['role' => 'Super Admin'], 'role'],
            'unknown status' => [['status' => 'pending'], 'status'],
            'no status' => [['status' => ''], 'status'],
            'short password' => [['password' => 'abc123', 'password_confirmation' => 'abc123'], 'password'],
            'password without numbers' => [['password' => 'only-letters', 'password_confirmation' => 'only-letters'], 'password'],
            'different repeat' => [['password_confirmation' => 'x'], 'password'],
        ];
    }

    #[DataProvider('invalid')]
    public function test_invalid_accounts_are_refused(array $changes, string $field): void
    {
        $this->superAdmin();
        Admin::factory()->create(['email' => 'taken@example.test']);
        $count = Admin::count();
        $this->from('/admin/admins/create')->post('/admin/admins', $this->form($changes))->assertSessionHasErrors($field)
            ->assertSessionMissing('_old_input.password')->assertSessionMissing('_old_input.password_confirmation');
        $this->assertSame($count, Admin::count());
    }

    public function test_password_hashes_are_never_shown(): void
    {
        $me = $this->superAdmin();
        $other = $this->account(RoleName::Admin);
        foreach (['/admin/dashboard', '/admin/admins', "/admin/admins/$other->id", "/admin/admins/$other->id/edit", "/admin/admins/$other->id/password", '/admin/password', '/admin/activity-log'] as $url) {
            $this->get($url)->assertOk()->assertDontSee($me->password, false)->assertDontSee($other->password, false)->assertDontSee('$2y$', false);
        }
        $this->assertArrayNotHasKey('password', $other->toArray());
    }

    public function test_a_blocked_account_is_logged_out_and_cannot_log_in_until_it_is_unblocked(): void
    {
        $account = $this->account(RoleName::Admin);
        $device = $this->loginOnOtherDevice($account);
        $boss = $this->superAdmin();
        $token = $account->refresh()->remember_token;
        $this->patch("/admin/admins/$account->id/block")->assertSessionHas('status');
        $this->patch("/admin/admins/$account->id/block");
        $this->assertFalse($account->refresh()->is_active);
        $this->assertNotSame($token, $account->remember_token);
        $this->get("/admin/admins/$account->id")->assertSee('Unblock');

        $login = fn () => $this->post('/admin/login', ['email' => $account->email, 'password' => AdminFactory::PASSWORD]);
        $this->post('/admin/logout');
        $login()->assertSessionHasErrors('email');
        $this->assertGuest();
        // a session that is still open somewhere is refused too
        $this->assertDeviceIsLoggedOut($device);

        $this->actingAs($boss)->patch("/admin/admins/$account->id/unblock")->assertSessionHas('status');
        $this->post('/admin/logout');
        $login()->assertRedirect('/admin/dashboard');
        $this->assertSame(1, AdminActivityLog::where('action', 'admin.block')->count());
        $this->assertSame(1, AdminActivityLog::where('action', 'admin.unblock')->count());
    }

    public function test_one_active_super_admin_always_remains(): void
    {
        $first = $this->superAdmin();
        $this->get("/admin/admins/$first->id")->assertDontSee('Block this account?');
        $this->patch("/admin/admins/$first->id/block")->assertForbidden();
        $this->put("/admin/admins/$first->id", ['name' => 'Me', 'email' => $first->email, 'role' => 'Moderator'])->assertSessionHasErrors('role');
        $this->assertTrue($first->fresh()->is_active && $first->fresh()->hasRole(RoleName::SuperAdmin));

        // the service itself refuses the last one, whoever asks
        $accounts = app(AdminAccounts::class);
        $this->assertFalse($accounts->block($first, $first));

        // two Super Admins block each other: the second request comes from an account that was just blocked
        $second = $this->account(RoleName::SuperAdmin);
        $this->assertTrue($accounts->block($first, $second->fresh()));
        $this->assertFalse($accounts->block($second, $first->fresh()));
        $this->assertTrue($first->fresh()->is_active);
        $this->assertFalse($second->fresh()->is_active);
    }

    public function test_a_super_admin_can_edit_their_own_name_but_other_super_admins_keep_role_and_password(): void
    {
        $me = $this->superAdmin();
        $this->put("/admin/admins/$me->id", ['name' => 'My new name', 'email' => $me->email])->assertSessionHasNoErrors();
        $this->assertSame('My new name', $me->fresh()->name);
        $other = $this->account(RoleName::SuperAdmin);
        foreach ([$me, $other] as $account) {
            $this->get("/admin/admins/$account->id/password")->assertForbidden();
            $this->put("/admin/admins/$account->id/password", ['current_password' => AdminFactory::PASSWORD, 'password' => self::NEW_PASSWORD, 'password_confirmation' => self::NEW_PASSWORD])->assertForbidden();
        }
    }

    public function test_a_password_can_be_reset_only_with_the_own_password(): void
    {
        $account = $this->account(RoleName::Moderator);
        $device = $this->loginOnOtherDevice($account);
        $this->superAdmin();
        $url = "/admin/admins/$account->id/password";
        $input = ['current_password' => 'wrong', 'password' => self::NEW_PASSWORD, 'password_confirmation' => self::NEW_PASSWORD];
        $this->put($url, $input)->assertSessionHasErrors('current_password');
        $this->assertTrue(Hash::check(AdminFactory::PASSWORD, $account->fresh()->password));

        $this->put($url, ['current_password' => AdminFactory::PASSWORD] + $input)->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check(self::NEW_PASSWORD, $account->fresh()->password));
        $this->assertStringNotContainsString(self::NEW_PASSWORD, AdminActivityLog::pluck('description')->implode(' '));
        $this->assertDeviceIsLoggedOut($device);
    }

    #[DataProvider('allRoles')]
    public function test_everyone_can_change_their_own_password_and_stays_logged_in(RoleName $role): void
    {
        $me = $this->account($role);
        $device = $this->loginOnOtherDevice($me);
        $this->actingAs($me->fresh());
        $this->get('/admin/password')->assertOk();
        $input = ['current_password' => AdminFactory::PASSWORD, 'password' => AdminFactory::PASSWORD, 'password_confirmation' => AdminFactory::PASSWORD];
        $this->put('/admin/password', $input)->assertSessionHasErrors('password');
        $this->put('/admin/password', ['password' => self::NEW_PASSWORD, 'password_confirmation' => self::NEW_PASSWORD] + $input)->assertRedirect('/admin/dashboard');
        $this->assertTrue(Hash::check(self::NEW_PASSWORD, $me->fresh()->password));
        $this->get('/admin/dashboard')->assertOk();
        $this->assertSame(['admin.login', 'admin.password-change'], AdminActivityLog::orderBy('id')->pluck('action')->all());
        $this->assertDeviceIsLoggedOut($device);
    }

    public static function allRoles(): array
    {
        return array_map(fn (RoleName $role) => [$role], RoleName::cases());
    }

    public function test_other_roles_and_guests_cannot_reach_accounts(): void
    {
        $target = $this->account(RoleName::Moderator);
        $url = "/admin/admins/$target->id";
        $calls = [['get', '/admin/admins'], ['get', '/admin/admins/create'], ['post', '/admin/admins'], ['get', $url], ['get', "$url/edit"], ['put', $url],
            ['patch', "$url/block"], ['patch', "$url/unblock"], ['get', "$url/password"], ['put', "$url/password"]];

        foreach ($calls as [$method, $address]) {
            $this->$method($address, $this->form())->assertRedirect('/admin/login');
        }
        foreach ([RoleName::Admin, RoleName::Moderator] as $role) {
            $this->actingAs($this->account($role))->get('/admin/dashboard')->assertDontSee('href="'.route('admin.admins.index').'"', false);
            foreach ($calls as [$method, $address]) {
                $this->$method($address, $this->form())->assertForbidden();
            }
        }
        $this->assertTrue($target->fresh()->is_active);
        $this->assertFalse(Admin::where('email', 'new.person@example.test')->exists());
    }

    public function test_there_is_no_registration_and_no_deletion(): void
    {
        $this->get('/admin/register')->assertNotFound();
        $me = $this->superAdmin();
        $this->delete("/admin/admins/$me->id")->assertStatus(405);
        Article::factory()->for($me, 'author')->create();
        $this->get("/admin/admins/$me->id")->assertOk()->assertSeeInOrder(['Articles written', '1']);
    }
}
