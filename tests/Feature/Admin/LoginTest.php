<?php

namespace Tests\Feature\Admin;

use App\Models\Admin;
use App\Models\AdminActivityLog;
use Database\Factories\AdminFactory;
use Tests\AdminTestCase;

class LoginTest extends AdminTestCase
{
    private function login(string $email, string $password = AdminFactory::PASSWORD)
    {
        return $this->from('/admin/login')->post('/admin/login', ['email' => $email, 'password' => $password]);
    }

    public function test_guests_are_sent_to_the_login_page(): void
    {
        $this->get('/admin/dashboard')->assertRedirect('/admin/login');
        $this->post('/admin/logout')->assertRedirect('/admin/login');
        $this->get('/admin/login')->assertOk()->assertSee('For administrators only');
    }

    public function test_an_admin_can_log_in_and_out(): void
    {
        $admin = Admin::factory()->create();
        $this->get('/admin/login');
        $before = session()->getId();

        $this->login($admin->email)->assertRedirect('/admin/dashboard');
        $this->assertAuthenticatedAs($admin);
        $this->assertNotSame($before, session()->getId(), 'the session number must change at login');
        $this->assertNotNull($admin->fresh()->last_login_at);
        $this->get('/admin/login')->assertRedirect('/admin/dashboard');

        $this->post('/admin/logout')->assertRedirect('/admin/login');
        $this->assertGuest();
        $this->assertSame(['admin.login', 'admin.logout'], AdminActivityLog::orderBy('id')->pluck('action')->all());
    }

    public function test_every_failed_login_gives_the_same_message(): void
    {
        $admin = Admin::factory()->create();
        $blocked = Admin::factory()->blocked()->create();

        foreach ([[$admin->email, 'wrong'], ['nobody@example.test', 'wrong'], [$blocked->email, AdminFactory::PASSWORD]] as [$email, $password]) {
            $this->login($email, $password)->assertRedirect('/admin/login')
                ->assertSessionHasErrors(['email' => 'The email or password is not correct.'])
                ->assertSessionHasInput('email', $email)->assertSessionMissing('_old_input.password');
            $this->assertGuest();
        }
    }

    public function test_the_fields_are_required(): void
    {
        $this->login('', '')->assertSessionHasErrors(['email', 'password']);
        $this->login('not-an-email')->assertSessionHasErrors('email');
        $this->post('/admin/login', ['email' => ['x'], 'password' => ['y']])->assertSessionHasErrors(['email', 'password']);
    }

    public function test_repeated_failures_are_stopped(): void
    {
        $admin = Admin::factory()->create();
        for ($i = 0; $i < 5; $i++) {
            $this->login($admin->email, 'wrong');
        }

        $this->login($admin->email)->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->assertStringContainsString('Too many login attempts', session('errors')->first('email'));

        $this->travel(14)->minutes();
        $this->login($admin->email)->assertSessionHasErrors(['email' => 'Too many login attempts. Please try again in 1 minute.']);
        $this->travel(61)->seconds();
        $this->login($admin->email)->assertRedirect('/admin/dashboard');
    }

    public function test_an_admin_who_is_blocked_while_logged_in_is_logged_out(): void
    {
        $admin = Admin::factory()->create();
        $this->login($admin->email);
        $admin->forceFill(['is_active' => false])->save();
        $this->app['auth']->forgetGuards();

        $this->get('/admin/dashboard')->assertRedirect('/admin/login');
        $this->assertGuest();
    }

    public function test_forms_without_a_csrf_token_are_refused(): void
    {
        // Laravel skips this check in tests, so it is switched on here
        $this->app['env'] = 'local';
        $this->post('/admin/login', ['email' => 'a@example.test', 'password' => 'x'])->assertStatus(419);
    }

    public function test_accents_do_not_give_new_attempts(): void
    {
        Admin::factory()->create(['email' => 'emma@example.test']);
        foreach (['emma', 'émma', 'EMMA', 'emmà', 'èmma'] as $name) {
            $this->login($name.'@example.test', 'wrong');
        }

        $this->login('emma@example.test')->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->assertStringContainsString('Too many login attempts', session('errors')->first('email'));
    }

    public function test_an_admin_who_was_away_too_long_has_to_log_in_again(): void
    {
        $admin = Admin::factory()->create();
        $this->login($admin->email);
        $this->get('/admin/dashboard')->assertOk();
        $this->travel(59)->minutes();
        $this->get('/admin/dashboard')->assertOk();
        $this->travel(61)->minutes();
        // a cookie with the right name is not enough
        $this->withCookie(auth('admin')->getRecallerName(), 'anything')->get('/admin/dashboard')->assertRedirect('/admin/login');
        $this->assertGuest();
    }

    public function test_keep_me_logged_in_lasts_until_the_password_is_changed(): void
    {
        $admin = Admin::factory()->create();
        $this->post('/admin/login', ['email' => $admin->email, 'password' => AdminFactory::PASSWORD, 'remember' => '1'])->assertCookie(auth('admin')->getRecallerName());
        $this->get('/admin/dashboard')->assertOk();
        $this->travel(5)->hours();
        $this->get('/admin/dashboard')->assertOk();

        $this->put('/admin/password', ['current_password' => AdminFactory::PASSWORD, 'password' => 'Fresh-water-77', 'password_confirmation' => 'Fresh-water-77'])->assertSessionHasNoErrors();
        $this->get('/admin/dashboard')->assertOk();
        $this->travel(61)->minutes();
        $this->get('/admin/dashboard')->assertRedirect('/admin/login');
    }

    public function test_admin_pages_are_not_kept_by_the_browser_and_cannot_be_framed(): void
    {
        $page = $this->get('/admin/login')->assertOk()->assertHeader('X-Frame-Options', 'SAMEORIGIN')->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringContainsString('no-store', $page->headers->get('Cache-Control'));
        $this->get('/admin')->assertRedirect('/admin/dashboard');
    }
}
