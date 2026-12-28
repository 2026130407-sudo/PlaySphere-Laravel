<?php

namespace Tests\Feature\Admin;

use App\Enums\RoleName;
use App\Models\Admin;
use App\Models\Article;
use App\Models\ArticleCategory;
use Tests\AdminTestCase;

class ArticleSearchTest extends AdminTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(Admin::factory()->withRole(RoleName::SuperAdmin)->create());
    }

    private function assertFinds(array $titles, array $query): void
    {
        $found = $this->get('/admin/articles?'.http_build_query($query))->assertOk()->viewData('articles')->pluck('title')->sort()->values()->all();
        $this->assertSame($titles, $found, json_encode($query));
    }

    public function test_search_and_filters_work_alone_and_together(): void
    {
        [$sleep, $food] = ArticleCategory::factory(2)->create();
        $author = Admin::factory()->create();
        Article::factory()->for($sleep, 'category')->for($author, 'author')->create(['title' => 'A sleep basics']);
        Article::factory()->for($sleep, 'category')->published()->create(['title' => 'B rest', 'intro' => 'Better SLEEP tonight']);
        Article::factory()->for($food, 'category')->for($author, 'author')->published()->create(['title' => 'C 100% fruit_salad']);
        Article::factory()->for($food, 'category')->create(['title' => 'D sleep, deleted'])->delete();

        $this->assertFinds(['A sleep basics', 'B rest', 'C 100% fruit_salad'], []);
        $this->assertFinds(['A sleep basics', 'B rest'], ['search' => ' sleep ']);
        $this->assertFinds(['C 100% fruit_salad'], ['category' => $food->id]);
        $this->assertFinds(['B rest', 'C 100% fruit_salad'], ['status' => 'published']);
        $this->assertFinds(['A sleep basics'], ['status' => 'draft']);
        $this->assertFinds(['A sleep basics', 'C 100% fruit_salad'], ['author' => $author->id]);
        $this->assertFinds(['B rest'], ['author' => 'none']);
        $this->assertFinds(['A sleep basics'], ['search' => 'sleep', 'category' => $sleep->id, 'status' => 'draft', 'author' => $author->id]);
        $this->assertFinds([], ['search' => 'sleep', 'category' => $food->id]);

        // these characters are searched for, they are not wildcards
        $this->assertFinds(['C 100% fruit_salad'], ['search' => '%']);
        $this->assertFinds(['C 100% fruit_salad'], ['search' => '_']);
        $this->assertFinds([], ['search' => '\\']);
        $this->assertFinds([], ['search' => "' OR 1=1 --"]);
    }

    public function test_unusable_filter_values_are_ignored(): void
    {
        Article::factory()->create(['title' => 'Only one']);
        foreach ([['category' => 'x'], ['status' => 'unknown'], ['author' => '-1'], ['search' => ['a']], ['category' => ['a']]] as $query) {
            $this->assertFinds(['Only one'], $query);
        }
        $this->get('/admin/articles?category=99999999999999999999999')->assertOk();
    }

    public function test_pages_keep_the_filters(): void
    {
        Article::factory(12)->published()->create();
        Article::factory()->create(['title' => 'Draft']);

        $first = $this->get('/admin/articles?status=published&search=article')->assertOk()->viewData('articles');
        $this->assertSame([10, 12, 2], [$first->count(), $first->total(), $first->lastPage()]);
        $this->assertStringContainsString('status=published', $first->nextPageUrl());
        $second = $this->get($first->nextPageUrl())->assertOk()->viewData('articles');
        $this->assertCount(2, $second);
        $this->assertEmpty($first->pluck('id')->intersect($second->pluck('id')));

        $this->get('/admin/articles?status=published&page=9')->assertRedirect();
    }
}
