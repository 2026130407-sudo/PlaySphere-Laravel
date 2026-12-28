<?php

namespace Tests\Feature\Admin;

use App\Enums\ActivityAction;
use App\Enums\RoleName;
use App\Models\Admin;
use App\Models\Article;
use App\Models\ArticleCategory;
use App\Services\ActivityLogger;
use App\Services\Player\Accounts;
use Database\Seeders\CatalogueSeeder;
use Illuminate\Support\Facades\DB;
use Tests\AdminTestCase;

class DashboardTest extends AdminTestCase
{
    public function test_the_figures_match_the_database(): void
    {
        [$sleep, $food, $empty] = ArticleCategory::factory(3)->create();
        Article::factory(3)->for($sleep, 'category')->published()->create();
        Article::factory(2)->for($sleep, 'category')->create();
        Article::factory()->for($food, 'category')->create();
        Article::factory(4)->for($food, 'category')->published()->create()->each->delete();
        Admin::factory()->blocked()->create();
        $boss = Admin::factory()->withRole(RoleName::SuperAdmin)->create();
        $page = $this->actingAs($boss)->get('/admin/dashboard')->assertOk();

        // counted again with plain SQL
        $prefix = DB::getTablePrefix();
        $sql = fn (string $query) => (int) DB::selectOne("select count(*) as n from {$prefix}$query")->n;
        $this->assertSame($sql('articles where deleted_at is null'), $page->viewData('total'));
        $this->assertSame(6, $page->viewData('total'));
        foreach ($page->viewData('statuses') as [$status, $count]) {
            $this->assertSame($sql("articles where deleted_at is null and status = '$status->value'"), $count);
        }
        $this->assertSame(['total' => $sql('admins'), 'blocked' => 1], $page->viewData('accounts'));
        $categories = $page->viewData('categories');
        $this->assertSame([[$sleep->id, 5, 3], [$food->id, 1, 0], [$empty->id, 0, 0]], $categories->map(fn ($c) => [$c->id, $c->articles_count, $c->published_count])->all());
        $this->assertSame($page->viewData('total'), $categories->sum('articles_count'));
        $page->assertSeeInOrder(['Articles', '6', 'Draft', '3', 'Pending', '0', 'Returned', '0', 'Published', '3', 'Categories', '3', 'Admin accounts', '2', '1 blocked']);
    }

    public function test_an_empty_system_shows_zeros(): void
    {
        $page = $this->actingAs(Admin::factory()->withRole(RoleName::SuperAdmin)->create())->get('/admin/dashboard')->assertOk();
        $this->assertSame(0, $page->viewData('total'));
        $page->assertSee('There are no categories yet.')->assertSee('No activity yet.');
    }

    public function test_each_role_sees_only_what_it_may_see(): void
    {
        $people = array_map(fn (RoleName $role) => Admin::factory()->withRole($role)->create(), RoleName::cases());
        foreach ($people as $person) {
            app(ActivityLogger::class)->log($person, ActivityAction::Login, $person, "Entry-$person->id.");
        }
        [$boss, $admin, $moderator] = $people;
        $open = fn (Admin $as) => $this->actingAs($as)->get('/admin/dashboard')->assertOk();

        $open($boss)->assertSee('Admin accounts')->assertSee('Open review queue')->assertSee("Entry-$admin->id.")->assertSee("Entry-$moderator->id.");
        $open($admin)->assertDontSee('Admin accounts')->assertDontSee('eview queue')->assertSee('My submissions')->assertSee("Entry-$admin->id.")->assertDontSee("Entry-$boss->id.")
            ->assertSee('href="'.route('admin.categories.index').'"', false);
        $open($moderator)->assertDontSee('Admin accounts')->assertDontSee('eview queue')->assertDontSee('My submissions')->assertSee("Entry-$moderator->id.")->assertDontSee("Entry-$boss->id.")
            ->assertDontSee('href="'.route('admin.categories.index').'"', false);
    }

    public function test_the_figures_of_each_role_count_only_its_articles(): void
    {
        [$boss, $admin, $moderator] = array_map(fn (RoleName $role) => Admin::factory()->withRole($role)->create(), RoleName::cases());
        $category = ArticleCategory::factory()->create();
        foreach ([[$admin, ['draft' => 2, 'pending' => 1, 'returned' => 1, 'published' => 1]], [$boss, ['draft' => 3, 'pending' => 2, 'published' => 4]]] as [$author, $numbers]) {
            foreach ($numbers as $status => $count) {
                Article::factory($count)->for($category, 'category')->for($author, 'author')->create(['status' => $status, 'review_note' => $status === 'returned' ? 'Please add a date.' : null]);
            }
        }
        $figures = function (Admin $as) {
            $page = $this->actingAs($as)->get('/admin/dashboard')->assertOk();
            $this->assertSame($page->viewData('total'), $page->viewData('categories')->sum('articles_count'));

            return [$page->viewData('total'), collect($page->viewData('statuses'))->mapWithKeys(fn ($s) => [$s[0]->value => $s[1]])->all()];
        };
        $this->assertSame([14, ['draft' => 5, 'pending' => 3, 'returned' => 1, 'published' => 5]], $figures($boss));
        $this->assertSame([5, ['draft' => 2, 'pending' => 1, 'returned' => 1, 'published' => 1]], $figures($admin));
        $this->assertSame([9, ['pending' => 3, 'returned' => 1, 'published' => 5]], $figures($moderator));
        $this->actingAs($admin)->get('/admin/dashboard')->assertSee('Please add a date.');
    }

    public function test_the_charts_count_real_records_in_malaysian_time(): void
    {
        [$boss, $admin, $moderator] = array_map(fn (RoleName $role) => Admin::factory()->withRole($role)->create(), RoleName::cases());
        $this->travelTo('2026-11-30 17:00:00'); // already 1 December in Malaysia
        $article = Article::factory()->for($admin, 'author')->create(['status' => 'pending']);
        $article->histories()->create(['admin_id' => $admin->id, 'action' => 'submitted']);
        $article->histories()->create(['admin_id' => $boss->id, 'action' => 'returned', 'note' => 'x']);
        Article::factory()->for($boss, 'author')->create(['status' => 'pending'])->histories()->create(['admin_id' => $boss->id, 'action' => 'submitted']);
        $this->travelTo('2026-12-29 04:00:00');

        $this->seed(CatalogueSeeder::class);
        $players = array_map(fn (string $name) => app(Accounts::class)->create(['username' => $name, 'email' => "$name@example.test", 'password' => 'Calm-river-42']), ['Luna', 'Milo']);
        foreach ([[0, '2026-12-28', 'server'], [0, '2026-12-28', 'server'], [1, '2026-12-28', 'server'], [1, '2026-12-27', 'import'], [1, '2026-12-15', 'server']] as $i => [$who, $day, $source]) {
            DB::table('reward_transactions')->insert(['user_id' => $players[$who]->id, 'ref' => "mood:$i", 'kind' => 'mood', 'label' => 'x', 'xp' => 50, 'points' => 0, 'source' => $source, 'day' => $day, 'created_at' => now()]);
        }
        $values = fn (Admin $as, string $key) => ($rows = $this->actingAs($as)->get('/admin/dashboard')->assertOk()->viewData($key)) === null ? null : array_column($rows, 'value', 'name');

        $this->assertSame(['July 2026' => 0, 'August 2026' => 0, 'September 2026' => 0, 'October 2026' => 0, 'November 2026' => 0, 'December 2026' => 2], $values($boss, 'months'));
        $this->assertSame(1, $values($admin, 'months')['December 2026']);
        $days = $values($boss, 'playerDays');
        $this->assertSame([14, '16 December', '29 December', 2, 2], [count($days), array_key_first($days), array_key_last($days), $days['28 December'], array_sum($days)]);
        $this->assertNull($values($admin, 'playerDays'));
        $this->assertNull($values($moderator, 'playerDays'));
        $this->actingAs($boss)->get('/admin/dashboard')->assertSee('Active players per day');
        $this->actingAs($admin)->get('/admin/dashboard')->assertDontSee('Active players per day')->assertSee('Your submissions per month');
    }

    public function test_a_category_link_of_an_admin_opens_the_articles_that_were_counted(): void
    {
        $category = ArticleCategory::factory()->create();
        Article::factory()->for($category, 'category')->published()->create(['title' => 'Written by somebody else']);
        $admin = Admin::factory()->withRole(RoleName::Admin)->create();
        Article::factory()->for($category, 'category')->for($admin, 'author')->create(['title' => 'Written by me']);

        $url = route('admin.articles.index', ['category' => $category->id, 'author' => $admin->id]);
        $this->actingAs($admin)->get('/admin/dashboard')->assertOk()->assertSee($url);
        $this->get($url)->assertOk()->assertSee('Written by me')->assertDontSee('Written by somebody else');
    }
}
