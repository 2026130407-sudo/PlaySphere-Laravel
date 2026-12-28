<?php

namespace Tests\Feature\Admin;

use App\Enums\RoleName;
use App\Http\Controllers\Admin\ArticlePdfController;
use App\Models\Admin;
use App\Models\Article;
use App\Models\ArticleCategory;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\AdminTestCase;

class ArticlePdfTest extends AdminTestCase
{
    /** What the last PDF was made from: the view's data and its HTML. */
    private array $data = [];

    private string $html = '';

    private function as(RoleName $role): void
    {
        $this->actingAs(Admin::factory()->withRole($role)->create());
    }

    /** Opens a PDF address, checks that a real PDF comes back and returns it. */
    private function pdf(string $url): TestResponse
    {
        View::composer(['admin.pdf.articles', 'admin.pdf.article'], function ($view) {
            $this->data = $view->getData();
        });
        $response = $this->get($url)->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $response->getContent());
        $this->assertStringContainsString('%%EOF', substr($response->getContent(), -10));
        $this->html = view(isset($this->data['article']) ? 'admin.pdf.article' : 'admin.pdf.articles', $this->data)->render();

        return $response;
    }

    private function pages(TestResponse $response): int
    {
        return preg_match_all('~/Type /Page\b(?!s)~', $response->getContent());
    }

    public function test_the_list_contains_every_matching_article_once_and_in_the_order_of_the_page(): void
    {
        $this->as(RoleName::SuperAdmin);
        [$sleep, $food] = ArticleCategory::factory(2)->create();
        $author = Admin::factory()->create();
        // all with the same time of editing, the hardest case for a fixed order
        Article::factory(23)->for($sleep, 'category')->for($author, 'author')->published()->create();
        Article::factory(4)->for($food, 'category')->create();
        Article::factory()->for($sleep, 'category')->create(['title' => 'In the bin'])->delete();
        Article::factory()->for($food, 'category')->create(['title' => 'Level 0 stress']);

        foreach (['', "category=$sleep->id", 'status=draft', "author=$author->id", 'author=none', 'search=article', 'search=0',
            "search=article&category=$sleep->id&status=published&author=$author->id", 'status=unknown'] as $query) {
            $onPages = collect();
            $url = '/admin/articles?'.$query;
            while ($url) {
                $page = $this->get($url)->assertOk()->viewData('articles');
                $onPages = $onPages->concat($page->pluck('id'));
                $url = $page->nextPageUrl();
            }
            $this->pdf('/admin/articles/pdf?'.$query);
            $inPdf = $this->data['articles']->pluck('id');
            $this->assertSame($onPages->all(), $inPdf->all(), $query);
            $this->assertSame($inPdf->unique()->count(), $inPdf->count());
            $this->assertNotEmpty($inPdf, $query);
            $this->assertSame($inPdf->count(), substr_count($this->html, '<strong>Article ') + substr_count($this->html, '<strong>Level '));
        }
    }

    public function test_the_list_names_its_title_date_filters_and_number(): void
    {
        $this->travelTo('2026-12-28 20:30:00');
        $this->as(RoleName::SuperAdmin);
        $category = ArticleCategory::factory()->create(['name' => 'Rest & Sleep']);
        Article::factory()->for($category, 'category')->create(['title' => 'One <b>night</b>']);
        $this->pdf("/admin/articles/pdf?search=night&category=$category->id&status=draft&author=none")
            ->assertHeader('Content-Disposition', 'inline; filename=articles-2026-12-29.pdf');

        // the date is shown in Malaysia time
        foreach (['Wellness Article List', '29 December 2026, 04:30', 'Search: <strong>“night”', 'Category: <strong>Rest &amp; Sleep', 'Status: <strong>Draft', 'Author: <strong>No author', 'Number of articles: <strong>1<', 'One &lt;b&gt;night&lt;/b&gt;'] as $text) {
            $this->assertStringContainsString($text, $this->html);
        }
    }

    public function test_an_empty_result_gives_a_pdf_that_says_so(): void
    {
        $this->as(RoleName::Admin);
        $this->pdf('/admin/articles/pdf');
        $this->assertStringContainsString('There are no articles yet.', $this->html);
        Article::factory()->published()->create();
        $response = $this->pdf('/admin/articles/pdf?search=nothing-like-this');
        $this->assertStringContainsString('No article matches these filters.', $this->html);
        $this->assertSame(1, $this->pages($response));
    }

    public function test_a_list_that_is_too_long_is_refused_and_not_shortened(): void
    {
        $this->as(RoleName::Admin);
        $row = Article::factory()->published()->create()->getAttributes();
        unset($row['id']);
        Article::insert(array_map(fn (int $i) => ['slug' => "copy-$i"] + $row, range(1, ArticlePdfController::MAX_ARTICLES)));
        $this->get('/admin/articles/pdf?status=published')->assertRedirect('/admin/articles?status=published')->assertSessionHas('error');
    }

    public function test_a_long_article_with_many_sources_and_special_characters_is_complete(): void
    {
        $this->as(RoleName::SuperAdmin);
        $body = [['type' => 'heading', 'items' => ['Größe & <Maß> “quoted”']], ['type' => 'tip', 'items' => ['First tip', 'Second tip é ≥ 5', 'Third tip']]];
        foreach (range(1, 60) as $i) {
            $body[] = ['type' => 'paragraph', 'items' => ["Paragraph-$i. ".str_repeat('A fairly long sentence about rest. ', 9)]];
        }
        $body[] = ['type' => 'list', 'items' => ['Item one', str_repeat('x', 400)]];
        $article = Article::factory()->create(['title' => "It's <script>alert(1)</script>", 'body' => $body]);
        foreach (range(1, 20) as $i) {
            $article->sources()->create(['title' => "Source-$i", 'url' => 'https://example.org/'.str_repeat('path/', 90).$i, 'position' => $i]);
        }

        $response = $this->pdf("/admin/articles/$article->id/pdf");
        $this->assertGreaterThan(4, $this->pages($response));
        $this->assertSame(60, substr_count($this->html, 'Paragraph-'));
        $this->assertSame(20, substr_count($this->html, 'Source-'));
        foreach ([$article->category->name, 'Größe &amp; &lt;Maß&gt; “quoted”', 'First tip', 'Second tip é ≥ 5', 'Third tip', 'Sources (20)'] as $text) {
            $this->assertStringContainsString($text, $this->html);
        }
        $this->assertStringNotContainsString('<script>', $this->html);
    }

    public static function roles(): array
    {
        return array_map(fn (RoleName $role) => [$role], RoleName::cases());
    }

    #[DataProvider('roles')]
    public function test_every_role_may_export_what_it_may_read(RoleName $role): void
    {
        $article = Article::factory()->published()->create();
        $hidden = Article::factory()->create();
        $this->as($role);
        $this->pdf('/admin/articles/pdf');
        $this->pdf("/admin/articles/$article->id/pdf");
        $this->get('/admin/articles?search=article')->assertSee(route('admin.articles.pdf', ['search' => 'article']), false);
        $this->get("/admin/articles/$article->id")->assertSee(route('admin.articles.show.pdf', $article), false);

        // a draft of someone else is only in the PDF of a Super Admin
        $mayRead = $role === RoleName::SuperAdmin;
        $this->get("/admin/articles/$hidden->id/pdf")->assertStatus($mayRead ? 200 : 403);
        $this->pdf('/admin/articles/pdf');
        $this->assertSame($mayRead, $this->data['articles']->contains('id', $hidden->id));
    }

    public function test_guests_blocked_admins_and_deleted_articles_are_refused(): void
    {
        $article = Article::factory()->create();
        $urls = ['/admin/articles/pdf', "/admin/articles/$article->id/pdf"];
        foreach ($urls as $url) {
            $this->get($url)->assertRedirect('/admin/login');
        }
        foreach ($urls as $url) {
            $this->actingAs(Admin::factory()->blocked()->create()->fresh())->get($url)->assertRedirect('/admin/login');
        }
        $article->delete();
        $this->as(RoleName::SuperAdmin);
        $this->get($urls[1])->assertNotFound();
    }

    public function test_the_export_asks_the_same_permission_as_the_pages(): void
    {
        $article = Article::factory()->create();
        $this->as(RoleName::SuperAdmin);
        Gate::define('view-articles', fn () => false);
        foreach (['/admin/articles', '/admin/articles/pdf', "/admin/articles/$article->id", "/admin/articles/$article->id/pdf"] as $url) {
            $this->get($url)->assertForbidden();
        }
    }
}
