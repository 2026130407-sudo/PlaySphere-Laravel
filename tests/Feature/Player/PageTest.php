<?php

namespace Tests\Feature\Player;

use App\Enums\ArticleStatus;
use App\Enums\RoleName;
use App\Models\Admin;
use App\Models\Article;
use App\Models\Player;
use App\Services\ArticleWorkflow;
use App\Services\Player\Community;
use Database\Seeders\ArticleSeeder;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Js;
use Tests\PlayerTestCase;

class PageTest extends PlayerTestCase
{
    public function test_every_page_opens_for_guests_and_players(): void
    {
        $this->seed(ArticleSeeder::class);
        $pages = ['/', '/about', '/games', '/learn', '/community', '/profile', '/articles', '/articles/why-good-sleep-matters', '/login', '/register', '/forgot-password', '/reset-password/abc?email=x@example.test'];

        foreach ([null, $this->player('Luna')] as $player) {
            $player && $this->as($player);

            foreach ($pages as $page) {
                $answer = $this->get($page)->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
                $this->assertStringContainsString('no-store', $answer->headers->get('Cache-Control'));
                $this->assertStringNotContainsString('$2y$', $answer->getContent());
                $this->assertSame($player !== null, str_contains($answer->getContent(), 'luna@example.test'), "account data on $page");
            }
        }
    }

    public function test_local_scripts_styles_and_pictures_on_the_pages_exist(): void
    {
        $this->seed(ArticleSeeder::class);

        foreach (['/', '/about', '/games', '/learn', '/community', '/profile', '/articles/short-play-break', '/login'] as $page) {
            preg_match_all('~(?:src|href)="http://localhost/((?:js|css|assets)/[^"?]+)|(assets/[\w./-]+\.webp) \d+w~', $this->get($page)->getContent(), $found);
            $files = array_filter(array_merge($found[1], $found[2]));
            $this->assertGreaterThan(5, count($files));

            foreach ($files as $file) {
                $this->assertFileExists(public_path($file), "used on $page");
            }
        }
    }

    public function test_the_menu_leads_to_the_admin_login_but_opens_no_admin_page(): void
    {
        $menu = file_get_contents(public_path('js/layout.js'));
        $this->assertSame(1, substr_count($menu, 'Admin Login'));
        $this->assertStringContainsString('href="${safe(PS_ADMIN)}"', $menu);
        $this->assertFileExists(public_path('assets/icons/shield-check.svg'));

        // the address follows the domain of the site
        $this->get('/')->assertSee('window.PS_ADMIN='.Js::from(route('admin.home')), false);
        $this->get('https://play.example.test/')->assertSee('window.PS_ADMIN='.Js::from('https://play.example.test/admin'), false);

        // guest and logged-in player: only the login form
        foreach ([null, $this->player('Luna')] as $player) {
            $player && $this->as($player);
            $this->followingRedirects()->get('/admin')->assertOk()->assertSee(route('admin.login.store'), false);
            $this->get('/admin/dashboard')->assertRedirect(route('admin.login'));
            $this->get('/admin/admins')->assertRedirect(route('admin.login'));
        }

        // an administrator who is logged in goes on to the dashboard
        $this->actingAs(Admin::factory()->create(), 'admin')->get('/admin')->assertRedirect(route('admin.dashboard'));
    }

    public function test_old_addresses_lead_to_the_new_ones(): void
    {
        $this->get('/index.html')->assertRedirect('/');
        $this->get('/games.html?play=2048&x=1')->assertRedirect('/games?play=2048');
        $this->get('/learn.html?game=sudoku')->assertRedirect('/learn?game=sudoku');
        $this->get('/article.html?a=short-play-break')->assertRedirect('/articles/short-play-break');
        $this->get('/article.html?a=//evil.example')->assertRedirect('/articles');
        $this->get('/login.html?next=community.html')->assertRedirect('/login?next=community');
        $this->get('/login.html?next=index.html%23faq')->assertRedirect('/login?next=home%23faq');
        $this->get('/dashboard')->assertRedirect('/profile');
        $this->get('/config.html')->assertNotFound();
    }

    public function test_only_published_articles_exist_for_players(): void
    {
        $this->seed(ArticleSeeder::class);
        $this->get('/community')->assertOk()->assertSee('Why Good Sleep Matters');
        $page = $this->get('/articles/why-good-sleep-matters')->assertOk()->assertSee('Sources and further reading')->assertSee('It is not medical advice.');
        $this->assertCount(3, $page->viewData('related'));

        $article = Article::where('slug', 'why-good-sleep-matters')->firstOrFail();

        foreach ([ArticleStatus::Draft, ArticleStatus::Pending, ArticleStatus::Returned] as $status) {
            $article->forceFill(['status' => $status])->save();
            $this->get('/articles/why-good-sleep-matters')->assertNotFound()->assertSee('We could not find that article')->assertDontSee('Why Good Sleep Matters');
            $this->get('/community')->assertDontSee('Why Good Sleep Matters');
        }

        $article->forceFill(['status' => ArticleStatus::Published])->save();
        $article->delete();
        $this->get('/articles/why-good-sleep-matters')->assertNotFound();
    }

    public function test_the_photos_of_the_project_owner_are_shown_with_their_articles(): void
    {
        $this->seed(ArticleSeeder::class);

        foreach (['balance-gaming-and-life' => 'game.jpg', 'why-good-sleep-matters' => 'healthy.jpg', 'everyday-mindfulness' => 'mentalHealth.jpg'] as $slug => $file) {
            $path = "assets/images/articles/$file";
            $this->assertSame('image/jpeg', getimagesize(public_path($path))['mime']);
            $this->get("/articles/$slug")->assertOk()->assertSee(asset($path), false);
            $this->get('/articles')->assertOk()->assertSee(asset($path), false);
        }
    }

    public function test_a_new_article_appears_after_its_approval_and_its_text_stays_text(): void
    {
        $boss = Admin::factory()->withRole(RoleName::SuperAdmin)->create();
        $article = Article::factory()->for($boss, 'author')->create(['slug' => 'new-one', 'title' => 'Rest <script>alert(1)</script>', 'status' => ArticleStatus::Draft,
            'body' => [['type' => 'heading', 'items' => ['<b>Head</b>']], ['type' => 'list', 'items' => ['One', '<img src=x>']], ['type' => 'tip', 'items' => ['Tip']], ['type' => 'paragraph', 'items' => ['Text & more']]]]);
        $article->sources()->create(['title' => 'WHO', 'url' => 'https://www.who.int/', 'position' => 1]);
        $workflow = app(ArticleWorkflow::class);
        $workflow->submit($article, $boss);
        $this->get('/articles/new-one')->assertNotFound();
        $workflow->approve($article, $boss, $article->latestSubmissionId());
        $this->get('/articles/new-one')->assertOk()->assertSee('Rest &lt;script&gt;alert(1)&lt;/script&gt;', false)->assertDontSee('<script>alert(1)', false)
            ->assertSee('<h2>&lt;b&gt;Head&lt;/b&gt;</h2>', false)->assertDontSee('<img src=x>', false)->assertSee('Practical tips')->assertSee('Text &amp; more', false)
            ->assertSee('assets/images/hero.svg', false);
        $this->get('/community')->assertSee('/articles/new-one', false);
    }

    public function test_a_name_cannot_break_out_of_the_page_script(): void
    {
        $player = $this->player();
        app(Community::class)->post($player, '</script><script>alert(1)</script>');
        $this->as($player)->get('/profile')->assertOk()->assertDontSee('</script><script>alert(1)', false);
    }

    public function test_a_forgotten_password_can_be_replaced_once_with_the_link(): void
    {
        Notification::fake();
        $player = $this->player('Luna');
        $answers = [];

        foreach (['luna@example.test', 'nobody@example.test'] as $email) {
            $this->from('/forgot-password')->post('/forgot-password', ['email' => $email])->assertRedirect('/forgot-password')->assertSessionHasNoErrors();
            $answers[] = session('status');
        }
        $this->assertSame($answers[0], $answers[1]);
        Notification::assertCount(1);
        $token = '';
        Notification::assertSentTo($player, ResetPassword::class, function (ResetPassword $mail) use (&$token, $player) {
            $token = $mail->token;
            $this->assertStringContainsString("/reset-password/$token?email=", $mail->toMail($player)->actionUrl);

            return true;
        });

        $this->as($player)->getJson('/api/state')->assertOk();
        $device = session()->all();
        $this->flushSession();
        $this->app['auth']->forgetGuards();

        $send = fn (array $changes = []) => $this->post('/reset-password', $changes + ['token' => $token, 'email' => 'luna@example.test', 'password' => 'Fresh-water-77', 'password_confirmation' => 'Fresh-water-77']);
        $send(['token' => 'wrong'])->assertSessionHasErrors('email');
        $send(['email' => 'nobody@example.test'])->assertSessionHasErrors('email');
        $send(['password' => 'short', 'password_confirmation' => 'short'])->assertSessionHasErrors('password');
        $send(['password_confirmation' => 'other'])->assertSessionHasErrors('password_confirmation');
        $this->assertTrue(Hash::check(self::PASSWORD, $player->fresh()->password));
        $send()->assertStatus(429);

        $this->travel(61)->seconds();
        $send()->assertRedirect('/login')->assertSessionHas('status');
        $this->assertTrue(Hash::check('Fresh-water-77', $player->fresh()->password));
        $this->travel(2)->minutes();
        $send(['password' => 'Again-water-78', 'password_confirmation' => 'Again-water-78'])->assertSessionHasErrors('email');
        $this->app['auth']->forgetGuards();
        $this->withSession($device)->getJson('/api/state')->assertUnauthorized();
    }

    public function test_a_reset_ends_the_login_in_this_browser_so_the_message_is_seen(): void
    {
        $token = Password::broker('players')->createToken($this->player('Luna'));
        $this->as($this->player('Other'));
        $this->post('/reset-password', ['token' => $token, 'email' => 'luna@example.test', 'password' => 'Fresh-water-77', 'password_confirmation' => 'Fresh-water-77'])->assertRedirect('/login')->assertSessionHas('status');
        $this->assertGuest('player');
    }

    public function test_reset_links_expire_and_are_not_sent_to_disabled_accounts(): void
    {
        Notification::fake();
        $player = $this->player('Luna');
        $token = Password::broker('players')->createToken($player);
        $this->travel(61)->minutes();
        $this->post('/reset-password', ['token' => $token, 'email' => 'luna@example.test', 'password' => 'Fresh-water-77', 'password_confirmation' => 'Fresh-water-77'])->assertSessionHasErrors('email');
        $player->forceFill(['is_active' => false])->save();
        $this->post('/forgot-password', ['email' => 'luna@example.test']);
        Notification::assertNothingSent();
        $this->assertSame(1, Player::count());
    }

    public function test_the_reset_link_uses_the_address_from_the_settings_and_not_from_the_request(): void
    {
        Notification::fake();
        $player = $this->player('Luna');
        $this->post('http://evil.example/forgot-password', ['email' => 'luna@example.test']);
        Notification::assertSentTo($player, ResetPassword::class, fn (ResetPassword $mail) => str_starts_with($mail->toMail($player)->actionUrl, config('app.url').'/reset-password/'));
    }

    public function test_a_broken_mail_server_does_not_show_which_addresses_have_an_account(): void
    {
        $this->player('Luna');
        config(['mail.default' => 'smtp', 'mail.mailers.smtp.host' => '127.0.0.1', 'mail.mailers.smtp.port' => 1]);

        foreach (['luna@example.test', 'nobody@example.test'] as $email) {
            $this->from('/forgot-password')->post('/forgot-password', ['email' => $email])->assertRedirect('/forgot-password')->assertSessionHas('status');
        }
    }

    public function test_a_reset_password_cannot_be_the_username(): void
    {
        $player = $this->player('river-2024');
        $data = ['email' => 'river-2024@example.test', 'password' => 'river-2024', 'password_confirmation' => 'river-2024'];
        $this->post('/reset-password', $data + ['token' => Password::broker('players')->createToken($player)])->assertSessionHasErrors('password');
        // without the right link the answer does not say that the username belongs to the address
        $this->post('/reset-password', $data + ['token' => 'wrong'])->assertSessionDoesntHaveErrors('password')->assertSessionHasErrors('email');
    }
}
