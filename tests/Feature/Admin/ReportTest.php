<?php

namespace Tests\Feature\Admin;

use App\Enums\RoleName;
use App\Http\Controllers\Admin\ReportController;
use App\Models\Admin;
use App\Models\Article;
use App\Models\ArticleCategory;
use App\Models\ArticleSubmissionHistory;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\View;
use Tests\AdminTestCase;

class ReportTest extends AdminTestCase
{
    private Admin $boss;

    private Admin $admin;

    private Admin $moderator;

    private ArticleCategory $sleep;

    private ArticleCategory $food;

    protected function setUp(): void
    {
        parent::setUp();
        [$this->boss, $this->admin, $this->moderator] = array_map(fn (RoleName $role) => Admin::factory()->withRole($role)->create()->fresh(), RoleName::cases());
        $this->sleep = ArticleCategory::factory()->create(['name' => 'A Sleep']);
        $this->food = ArticleCategory::factory()->create(['name' => 'B Food']);
        // 15:59 UTC is still the 27th in Malaysia, 16:00 is the 28th
        $this->article('2026-12-27 15:59:59', $this->sleep, $this->admin, 'published', ['submitted', 'returned', 'resubmitted', 'approved']);
        $this->article('2026-12-27 16:00:00', $this->sleep, $this->admin, 'draft', []);
        $this->article('2026-12-28 10:00:00', $this->food, $this->admin, 'pending', ['submitted']);
        $this->article('2026-12-28 11:00:00', $this->food, $this->boss, 'returned', ['submitted', 'returned']);
        $this->article('2026-12-28 12:00:00', $this->food, $this->boss, 'draft', []);
        $this->article('2026-12-28 12:30:00', $this->food, $this->admin, 'published', ['submitted', 'approved'])->delete();
        $this->travelTo('2026-12-28 13:00:00');
    }

    private function article(string $time, ArticleCategory $category, Admin $author, string $status, array $steps): Article
    {
        $this->travelTo($time);
        $article = Article::factory()->for($category, 'category')->for($author, 'author')->create(['status' => $status]);
        foreach ($steps as $step) {
            $article->histories()->create(['admin_id' => in_array($step, ['returned', 'approved']) ? $this->boss->id : $author->id, 'action' => $step]);
        }

        return $article;
    }

    /** The rows of a report as plain texts. */
    private function rows(Admin $as, string $query): array
    {
        return $this->actingAs($as)->get('/admin/reports?'.$query)->assertOk()->viewData('rows')
            ->map(fn ($row) => array_map(fn ($cell) => $cell instanceof \UnitEnum ? $cell->value : $cell, $row))->all();
    }

    public function test_the_summary_matches_the_database(): void
    {
        $rows = $this->rows($this->boss, '');
        $this->assertSame([['draft', 2], ['pending', 1], ['returned', 1], ['published', 1], ['Total articles', 5]], $rows);
        foreach (array_slice($rows, 0, 4) as [$status, $count]) {
            $this->assertSame(DB::selectOne('select count(*) n from '.DB::getTablePrefix().'articles where deleted_at is null and status = ?', [$status])->n, $count);
        }
        $this->assertSame([['draft', 1], ['pending', 1], ['returned', 0], ['published', 1], ['Total articles', 3]], $this->rows($this->admin, 'report=summary'));
        $this->assertSame([['pending', 1], ['returned', 1], ['published', 1], ['Total articles', 3]], $this->rows($this->moderator, 'report=summary'));
    }

    public function test_the_category_report_and_every_filter(): void
    {
        $this->assertSame([['A Sleep', 1, 0, 0, 1, 2], ['B Food', 1, 1, 1, 0, 3], ['Total', 2, 1, 1, 1, 5]], $this->rows($this->boss, 'report=categories'));
        $this->assertSame([['B Food', 1, 1, 1, 0, 3], ['Total', 1, 1, 1, 0, 3]], $this->rows($this->boss, "report=categories&category={$this->food->id}"));
        $total = fn (string $query) => collect($this->rows($this->boss, 'report=summary&'.$query))->last()[1];
        $this->assertSame(4, $total('from=2026-12-28'), 'days are Malaysian days');
        $this->assertSame(1, $total('to=2026-12-27'));
        $this->assertSame(2, $total('status=draft'));
        $this->assertSame(3, $total("author={$this->admin->id}"));
        $this->assertSame(1, $total("author={$this->boss->id}&status=draft&category={$this->food->id}&from=2026-12-28&to=2026-12-28"));
        $this->assertSame(5, $total('from=2026-02-31&to[]=1&status=x&category=-1&author=x'));
    }

    public function test_submission_and_review_reports_list_every_step(): void
    {
        $kinds = fn (Admin $as, string $query) => array_map(fn ($row) => $row[2], $this->rows($as, $query));
        $this->assertSame(['Submitted for review', 'Submitted for review', 'Submitted again', 'Submitted for review'], $kinds($this->boss, 'report=submissions'));
        $this->assertSame(['Returned for revision', 'Approved and published', 'Returned for revision'], $kinds($this->boss, 'report=reviews'));
        $this->assertSame(['Approved and published', 'Returned for revision'], $kinds($this->admin, 'report=reviews'));
        $this->assertSame(['Returned for revision'], $kinds($this->moderator, 'report=reviews&from=2026-12-28'));
        $this->assertCount(1, $kinds($this->boss, 'report=submissions&status=pending'));
        $this->get('/admin/reports?report=submissions')->assertSee($this->boss->name);
        // another author cannot be chosen by someone who only gets their own articles
        $this->assertCount(3, $kinds($this->admin, "report=submissions&author={$this->boss->id}"));
        $this->get('/admin/reports')->assertDontSee('name="author"', false);
    }

    public function test_the_pdf_contains_the_same_rows_as_the_page(): void
    {
        $data = [];
        View::composer('admin.pdf.report', function ($view) use (&$data) {
            $data = $view->getData();
        });
        foreach ([$this->admin, $this->moderator, $this->boss] as $person) {
            foreach (['summary', 'categories', 'submissions', 'reviews'] as $report) {
                foreach ($person->is($this->boss) ? ['', "&from=2026-12-28&category={$this->food->id}"] : [''] as $filter) {
                    $page = $this->rows($person, "report=$report$filter");
                    $response = $this->get("/admin/reports/pdf?report=$report$filter")->assertOk()->assertHeader('Content-Type', 'application/pdf');
                    $this->assertStringStartsWith('%PDF-', $response->getContent());
                    $pdf = $data['rows']->map(fn ($row) => array_map(fn ($cell) => $cell instanceof \UnitEnum ? $cell->value : $cell, $row))->all();
                    $this->assertEquals($page, $pdf, "$report$filter");
                }
            }
        }
        $html = view('admin.pdf.report', $data)->render();
        $this->assertStringContainsString('Review Activity Report', $html);
        $this->assertStringContainsString('Category: <strong>B Food', $html);
        $this->post('/admin/logout');
        $this->get('/admin/reports')->assertRedirect('/admin/login');
        $this->get('/admin/reports/pdf')->assertRedirect('/admin/login');
    }

    public function test_long_reports_have_pages_and_too_long_pdfs_are_refused(): void
    {
        $id = Article::where('status', 'pending')->value('id');
        ArticleSubmissionHistory::insert(array_fill(0, ReportController::MAX_ROWS, ['article_id' => $id, 'admin_id' => $this->admin->id, 'action' => 'submitted', 'created_at' => now()]));
        $steps = $this->actingAs($this->boss)->get('/admin/reports?report=submissions&status=pending')->viewData('steps');
        $this->assertSame([501, 20], [$steps->total(), $steps->count()]);
        $this->assertStringContainsString('report=submissions', $steps->nextPageUrl());
        $this->get('/admin/reports/pdf?report=submissions&status=pending')->assertRedirect('/admin/reports?report=submissions&status=pending')->assertSessionHas('error');
    }
}
