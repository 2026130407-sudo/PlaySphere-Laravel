<?php

namespace Tests\Feature\Admin;

use App\Enums\RoleName;
use App\Models\Admin;
use App\Models\AdminActivityLog;
use App\Models\Article;
use App\Models\ArticleCategory;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\AdminTestCase;

class CategoryTest extends AdminTestCase
{
    private function as(RoleName $role): static
    {
        return $this->actingAs(Admin::factory()->withRole($role)->create());
    }

    public static function managers(): array
    {
        return [[RoleName::SuperAdmin], [RoleName::Admin]];
    }

    #[DataProvider('managers')]
    public function test_a_category_can_be_created_viewed_renamed_and_deleted(RoleName $role): void
    {
        $this->as($role);
        $this->get('/admin/categories/create')->assertOk();
        $this->post('/admin/categories', ['name' => '  Better Sleep  '])->assertRedirect('/admin/categories')->assertSessionHas('status');
        $category = ArticleCategory::sole();
        $this->assertSame(['Better Sleep', 'better-sleep'], [$category->name, $category->slug]);

        $this->get('/admin/categories')->assertOk()->assertSee('Better Sleep');
        $this->get("/admin/categories/$category->id")->assertOk()->assertSee('better-sleep');
        $this->get("/admin/categories/$category->id/edit")->assertOk()->assertSee('value="Better Sleep"', false);

        $this->put("/admin/categories/$category->id", ['name' => 'Rest'])->assertRedirect('/admin/categories');
        $this->assertSame(['Rest', 'better-sleep'], [$category->fresh()->name, $category->fresh()->slug]);

        $this->delete("/admin/categories/$category->id")->assertSessionHas('status');
        $this->assertModelMissing($category);
        $this->assertSame(['category.create', 'category.update', 'category.delete'], AdminActivityLog::orderBy('id')->pluck('action')->all());
    }

    public function test_the_name_is_checked(): void
    {
        $this->as(RoleName::Admin);
        $taken = ArticleCategory::factory()->create(['name' => 'Stress']);
        $other = ArticleCategory::factory()->create();

        foreach (['', 'x', str_repeat('a', 61), 'stress', ['array']] as $name) {
            $this->post('/admin/categories', ['name' => $name])->assertSessionHasErrors('name');
            $this->put("/admin/categories/$other->id", ['name' => $name])->assertSessionHasErrors('name');
        }

        $this->put("/admin/categories/$taken->id", ['name' => 'Stress'])->assertSessionHasNoErrors();
        $this->assertSame(2, ArticleCategory::count());
    }

    public function test_names_that_give_the_same_slug_both_work(): void
    {
        $this->as(RoleName::Admin);
        foreach (['Mind Body', 'Mind-Body', '健康'] as $name) {
            $this->post('/admin/categories', ['name' => $name])->assertSessionHasNoErrors();
        }
        $slugs = ArticleCategory::orderBy('id')->pluck('slug');
        $this->assertSame(['mind-body', 'mind-body-2'], $slugs->take(2)->all());
        $this->assertNotEmpty($slugs[2]);
    }

    public function test_a_category_with_articles_is_not_deleted_even_if_they_are_in_the_bin(): void
    {
        $this->as(RoleName::SuperAdmin);
        $article = Article::factory()->create();
        $url = "/admin/categories/$article->category_id";

        $this->delete($url)->assertSessionHas('error');
        $article->delete();
        $this->delete($url)->assertSessionHas('error');
        $this->assertModelExists($article->category);
        $this->get('/admin/categories')->assertSee('1 in bin')->assertDontSee('Delete this category?');
    }

    public function test_moderators_and_guests_are_refused(): void
    {
        $category = ArticleCategory::factory()->create();
        $calls = [['get', '/admin/categories'], ['get', '/admin/categories/create'], ['post', '/admin/categories'], ['get', "/admin/categories/$category->id"],
            ['get', "/admin/categories/$category->id/edit"], ['put', "/admin/categories/$category->id"], ['delete', "/admin/categories/$category->id"]];

        foreach ($calls as [$method, $url]) {
            $this->$method($url)->assertRedirect('/admin/login');
        }
        $this->as(RoleName::Moderator)->get('/admin/dashboard')->assertDontSee('href="'.route('admin.categories.index').'"', false);
        foreach ($calls as [$method, $url]) {
            $this->$method($url)->assertForbidden();
        }
        $this->assertModelExists($category);
    }

    public function test_the_list_has_pages(): void
    {
        ArticleCategory::factory(11)->create();
        $this->as(RoleName::Admin)->get('/admin/categories')->assertViewHas('categories', fn ($page) => $page->count() === 10 && $page->total() === 11);
        $this->get('/admin/categories?page=2')->assertViewHas('categories', fn ($page) => $page->count() === 1);
    }
}
