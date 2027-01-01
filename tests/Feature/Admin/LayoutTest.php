<?php

namespace Tests\Feature\Admin;

use App\Enums\RoleName;
use App\Models\Admin;
use App\Models\Article;
use Database\Seeders\CatalogueSeeder;
use Illuminate\Testing\TestResponse;
use Tests\AdminTestCase;

/** Menu, tabs, the way back to the main website and the shared theme. */
class LayoutTest extends AdminTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CatalogueSeeder::class);
    }

    private function as(RoleName $role): static
    {
        return $this->actingAs(Admin::factory()->withRole($role)->create()->fresh());
    }

    /** @return array{0: list<string>, 1: list<string>} the texts of the links and of the marked ones */
    private function links(TestResponse $page, string $label): array
    {
        if (! preg_match('~<nav[^>]*aria-label="'.preg_quote(e($label), '~').'"[^>]*>(.*?)</nav>~s', $page->getContent(), $nav)) {
            return [[], []];
        }
        preg_match_all('~<a class="([^"]*)"[^>]*>(.*?)</a>~s', $nav[1], $found);
        $texts = array_map(fn (string $html) => trim(html_entity_decode(strip_tags(preg_replace('~<span.*~s', '', $html)))), $found[2]);

        return [$texts, array_values(array_filter($texts, fn (int $i) => preg_match('/\bactive\b/', $found[1][$i]), ARRAY_FILTER_USE_KEY))];
    }

    public function test_each_role_gets_its_menu_and_tabs(): void
    {
        $common = ['Dashboard', 'Articles', 'Game Management', 'Users', 'Activity Log & Reports'];
        $reader = ['Dashboard', 'Articles', 'Game Management', 'Activity Log & Reports'];
        $expected = [
            [RoleName::SuperAdmin, [...$common, 'Administrators'], ['All Articles', 'My Submissions', 'Review Queue', 'Categories']],
            [RoleName::Admin, $common, ['All Articles', 'My Submissions', 'Categories']],
            [RoleName::Moderator, $reader, ['All Articles']],
        ];

        foreach ($expected as [$role, $menu, $tabs]) {
            $page = $this->as($role)->get('/admin/articles')->assertOk();
            $this->assertSame([$menu, ['Articles']], $this->links($page, 'Pages'), $role->value);
            $this->assertSame([$tabs, ['All Articles']], $this->links($page, 'Articles'), $role->value);
            // every link of the menu and the tabs opens
            preg_match_all('~<nav[^>]*aria-label="(?:Pages|Articles)".*?</nav>~s', $page->getContent(), $navs);
            preg_match_all('~href="([^"]+)"~', implode($navs[0]), $urls);
            foreach (array_unique($urls[1]) as $url) {
                $this->get($url)->assertOk();
            }
        }
    }

    public function test_every_page_marks_its_section_and_tab(): void
    {
        $article = Article::factory()->create();
        $this->as(RoleName::SuperAdmin);
        $pages = [
            '/admin/dashboard' => ['Dashboard'],
            '/admin/articles/create' => ['Articles', 'All Articles'],
            "/admin/articles/$article->id" => ['Articles', 'All Articles'],
            '/admin/submissions' => ['Articles', 'My Submissions'],
            '/admin/reviews' => ['Articles', 'Review Queue'],
            '/admin/categories' => ['Articles', 'Categories'],
            '/admin/games' => ['Game Management', 'Overview'],
            '/admin/games/categories' => ['Game Management', 'Categories'],
            '/admin/users' => ['Users'],
            '/admin/activity-log' => ['Activity Log & Reports', 'Activity Log'],
            '/admin/reports' => ['Activity Log & Reports', 'Reports'],
            '/admin/admins' => ['Administrators'],
        ];
        foreach ($pages as $url => $marked) {
            $page = $this->get($url)->assertOk();
            $this->assertSame([$marked[0]], $this->links($page, 'Pages')[1], $url);
            $this->assertSame(array_slice($marked, 1), $this->links($page, $marked[0])[1], $url);
        }
        // pages of one's own account belong to no section
        foreach (['/admin/password', '/admin/notifications'] as $url) {
            $this->assertSame([], $this->links($this->get($url)->assertOk(), 'Pages')[1]);
        }
    }

    public function test_the_review_tab_counts_waiting_articles(): void
    {
        Article::factory(3)->create(['status' => 'pending']);
        $this->as(RoleName::SuperAdmin)->get('/admin/articles')->assertSee('<span class="tab-count">3<', false);
        $this->as(RoleName::Admin)->get('/admin/articles')->assertDontSee('tab-count');
    }

    public function test_every_page_leads_back_to_the_main_website(): void
    {
        $home = 'href="'.route('home').'"';
        $this->get('/admin/login')->assertOk()->assertSee($home, false)->assertSee('Back to Main Website');
        $this->as(RoleName::Admin);
        foreach (['dashboard', 'articles', 'games', 'users', 'activity-log', 'reports', 'notifications', 'password'] as $page) {
            $this->get("/admin/$page")->assertOk()->assertSee($home, false)->assertSee('Back to PlaySphere');
        }

        // after logging out the login page offers the way back, and the admin pages are closed
        $this->followingRedirects()->post('/admin/logout')->assertOk()->assertSee('Admin Login')->assertSee('Back to Main Website');
        $this->assertGuest();
        $this->get('/')->assertOk();
    }

    public function test_both_sides_use_the_same_colours_and_theme(): void
    {
        foreach (['/', '/admin/login'] as $url) {
            $page = $this->get($url)->assertOk()->getContent();
            $this->assertMatchesRegularExpression('~css/tokens\.css\?v=\d~', $page);
            // the theme is set before the page is drawn
            $this->assertLessThan(strpos($page, '<body'), strpos($page, 'js/theme.js'));
        }
        $this->as(RoleName::Admin)->get('/admin/dashboard')->assertSee('data-theme-toggle', false)->assertSee('js/theme.js', false);
        // the colours are written down once
        $this->assertStringNotContainsString('--bg:#07091a', file_get_contents(public_path('css/style.css')));
        $this->assertStringContainsString('html[data-theme=light]{color-scheme:light', file_get_contents(public_path('css/tokens.css')));
    }
}
