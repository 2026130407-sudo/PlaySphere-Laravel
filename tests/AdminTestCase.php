<?php

namespace Tests;

use App\Models\Admin;
use Database\Factories\AdminFactory;
use Illuminate\Contracts\Auth\Authenticatable;

/** Tests of the admin side: "logged in" always means logged in as an administrator. */
abstract class AdminTestCase extends TestCase
{
    public function actingAs(Authenticatable $user, $guard = 'admin'): static
    {
        // the session remembers a fingerprint of the password; another person starts without it
        $this->app['session']->forget(['password_hash_admin', 'admin_seen_at']);

        return parent::actingAs($user, $guard);
    }

    /**
     * Logs in like another browser would and returns what that browser's session contains.
     */
    protected function loginOnOtherDevice(Admin $admin, string $password = AdminFactory::PASSWORD): array
    {
        $this->flushSession();
        $this->app['auth']->forgetGuards();
        $this->post('/admin/login', ['email' => $admin->email, 'password' => $password])->assertRedirect('/admin/dashboard');
        $this->get('/admin/dashboard')->assertOk();
        $device = session()->all();
        $this->flushSession();
        $this->app['auth']->forgetGuards();

        return $device;
    }

    protected function assertDeviceIsLoggedOut(array $device): void
    {
        $this->flushSession();
        $this->app['auth']->forgetGuards();
        $this->withSession($device)->get('/admin/dashboard')->assertRedirect('/admin/login');
        $this->assertGuest();
    }

    public function assertAuthenticatedAs($user, $guard = 'admin'): static
    {
        return parent::assertAuthenticatedAs($user, $guard);
    }

    public function assertGuest($guard = 'admin'): static
    {
        return parent::assertGuest($guard);
    }
}
