<?php

namespace Tests\Feature\Admin;

use App\Enums\ArticleStatus;
use App\Enums\RoleName;
use App\Models\Admin;
use App\Models\AdminActivityLog;
use App\Models\Article;
use App\Models\ArticleCategory;
use App\Models\ArticleSource;
use App\Models\ArticleSubmissionHistory;
use Database\Seeders\RoleSeeder;
use Illuminate\Testing\TestResponse;
use LogicException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\AdminTestCase;

/** The Wellness Article Submission and Approval Process. */
class WorkflowTest extends AdminTestCase
{
    private Admin $boss;

    private Admin $admin;

    private Admin $moderator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        [$this->boss, $this->admin, $this->moderator] = array_map(
            fn (RoleName $role) => Admin::factory()->withRole($role)->create()->fresh(), RoleName::cases());
    }

    private function form(array $changes = []): array
    {
        return $changes + ['title' => 'Calm evenings', 'category_id' => ArticleCategory::factory()->create()->id, 'intro' => 'How to end the day.',
            'content' => 'Dim the lights.', 'sources' => [['title' => 'One', 'url' => 'https://example.org/1']]];
    }

    private function article(string $status, ?Admin $author = null, bool $source = true): Article
    {
        $article = Article::factory()->for($author ?? $this->admin, 'author')->create(['status' => $status]);
        if ($source) {
            $article->sources()->create(['title' => 'S', 'url' => 'https://example.org', 'position' => 1]);
        }
        if ($status === 'pending') {
            $article->forceFill(['submitted_by' => $article->admin_id, 'submitted_at' => now()])->save();
            $article->histories()->create(['admin_id' => $article->admin_id, 'action' => 'submitted']);
        }

        return $article;
    }

    private function review(Article $article, string $decision, array $input = []): TestResponse
    {
        return $this->post("/admin/reviews/$article->id/$decision", $input + ['submission' => $article->latestSubmissionId()]);
    }

    public function test_the_whole_process_from_draft_to_publication_with_one_revision(): void
    {
        // the author writes, saves and changes a draft
        $this->travelTo('2026-12-28 08:00:00');
        $this->actingAs($this->admin)->post('/admin/articles', $this->form())->assertSessionHasNoErrors();
        $article = Article::sole();
        $this->put("/admin/articles/$article->id", $this->form(['title' => 'Calmer evenings']))->assertSessionHas('status', 'The article was saved.');
        $this->assertSame([ArticleStatus::Draft, null], [$article->refresh()->status, $article->submitted_at]);

        // submits it
        $this->travelTo('2026-12-28 09:00:00');
        $this->post("/admin/articles/$article->id/submit")->assertSessionHas('status');
        $article->refresh();
        $this->assertSame([ArticleStatus::Pending, $this->admin->id, '2026-12-28 09:00:00'], [$article->status, $article->submitted_by, $article->submitted_at->toDateTimeString()]);

        // the reviewer finds it and returns it with a comment
        $this->travelTo('2026-12-28 10:00:00');
        $this->actingAs($this->boss)->get('/admin/reviews')->assertOk()->assertSee('Calmer evenings')->assertSee($this->admin->name);
        $this->get("/admin/reviews/$article->id")->assertOk()->assertSee('How to end the day.')->assertSee('Dim the lights.')->assertSee('https://example.org/1')->assertSee('Approve and publish');
        $this->review($article, 'return', ['note' => "Add a second source.\nCheck the title."])->assertRedirect('/admin/reviews');
        $article->refresh();
        $this->assertSame([ArticleStatus::Returned, $this->boss->id, "Add a second source.\nCheck the title.", '2026-12-28 10:00:00'],
            [$article->status, $article->reviewed_by, $article->review_note, $article->reviewed_at->toDateTimeString()]);

        // the author reads the comment, corrects the same article and submits it again
        $this->travelTo('2026-12-28 11:00:00');
        $this->actingAs($this->admin);
        foreach (['/admin/submissions', "/admin/articles/$article->id", "/admin/articles/$article->id/edit", '/admin/dashboard'] as $url) {
            $this->get($url)->assertOk()->assertSee('Add a second source.');
        }
        $two = ['sources' => [['title' => 'One', 'url' => 'https://example.org/1'], ['title' => 'Two', 'url' => 'https://example.org/2']]];
        $this->put("/admin/articles/$article->id", $this->form(['title' => 'Quiet evenings'] + $two));
        $this->assertSame(ArticleStatus::Returned, $article->refresh()->status, 'saving alone does not submit');
        $this->put("/admin/articles/$article->id", $this->form(['title' => 'Quiet evenings', 'next' => 'submit'] + $two))->assertSessionHasNoErrors();
        $article->refresh();
        $this->assertSame([ArticleStatus::Pending, '2026-12-28 11:00:00'], [$article->status, $article->submitted_at->toDateTimeString()]);
        $this->assertSame([1, 2], [Article::count(), ArticleSource::count()], 'no second record and no doubled sources');

        // the earlier comment is still there for the reviewer, who approves
        $this->travelTo('2026-12-28 12:00:00');
        $this->actingAs($this->boss)->get("/admin/reviews/$article->id")->assertOk()->assertSee('Add a second source.');
        $this->review($article, 'approve')->assertRedirect('/admin/reviews')->assertSessionHas('status');
        $article->refresh();
        $this->assertSame([ArticleStatus::Published, null, '2026-12-28 12:00:00', '2026-12-28 12:00:00'],
            [$article->status, $article->review_note, $article->reviewed_at->toDateTimeString(), $article->published_at->toDateTimeString()]);
        $this->get('/admin/reviews')->assertSee('No articles are waiting for review.');

        // the history and the log are complete
        $this->assertSame([['submitted', $this->admin->id, null], ['returned', $this->boss->id, "Add a second source.\nCheck the title."],
            ['resubmitted', $this->admin->id, null], ['approved', $this->boss->id, null]],
            $article->histories->map(fn ($step) => [$step->action->value, $step->admin_id, $step->note])->all());
        $this->actingAs($this->admin)->get("/admin/articles/$article->id")->assertSee('Add a second source.')->assertSee('Published');
        $this->get('/admin/submissions?status=published')->assertSee('Quiet evenings');
        $this->assertSame(['article.create', 'article.update', 'article.submit', 'article.return', 'article.update', 'article.update', 'article.resubmit', 'article.approve', 'article.publish'],
            AdminActivityLog::orderBy('id')->pluck('action')->all());
    }

    public function test_an_article_can_be_written_and_submitted_in_one_step(): void
    {
        $this->actingAs($this->admin)->post('/admin/articles', $this->form(['next' => 'submit']))->assertSessionHasNoErrors();
        $this->assertSame(ArticleStatus::Pending, Article::sole()->status);
    }

    public function test_a_pending_article_is_locked_for_everyone(): void
    {
        $article = $this->article('pending');
        foreach ([$this->admin, $this->boss] as $person) {
            $this->actingAs($person)->get("/admin/articles/$article->id/edit")->assertForbidden();
            $this->put("/admin/articles/$article->id", $this->form())->assertForbidden();
            $this->delete("/admin/articles/$article->id")->assertForbidden();
            $this->get("/admin/articles/$article->id")->assertOk()->assertSee('waiting for review');
        }
        $this->assertNotSoftDeleted($article);
    }

    public function test_steps_cannot_be_done_twice_or_in_the_wrong_order(): void
    {
        $article = $this->article('draft');
        $this->actingAs($this->admin)->post("/admin/articles/$article->id/submit");
        $this->post("/admin/articles/$article->id/submit")->assertSessionHas('error');
        $this->assertSame(1, ArticleSubmissionHistory::count());

        $this->actingAs($this->boss);
        $this->review($article, 'approve')->assertSessionHas('status');
        $this->review($article, 'approve')->assertSessionHas('error');
        $this->review($article, 'return', ['note' => 'Too late'])->assertSessionHas('error');
        $this->assertSame([ArticleStatus::Published, 2], [$article->refresh()->status, ArticleSubmissionHistory::count()]);
        $this->assertSame(1, AdminActivityLog::where('action', 'article.approve')->count());
        $this->get("/admin/reviews/$article->id")->assertRedirect("/admin/articles/$article->id");
        $this->post("/admin/articles/$article->id/submit")->assertSessionHas('error');

        // never from draft or returned directly to published
        foreach (['draft', 'returned'] as $status) {
            $other = $this->article($status);
            $this->review($other, 'approve')->assertSessionHas('error');
            $this->assertSame($status, $other->fresh()->status->value);
        }
    }

    public function test_a_reviewer_cannot_decide_about_a_version_they_have_not_read(): void
    {
        $article = $this->article('pending');
        $old = $article->latestSubmissionId();
        $this->actingAs($this->boss);
        $this->review($article, 'return', ['note' => 'Change it']);
        $this->actingAs($this->admin)->post("/admin/articles/$article->id/submit");

        $this->actingAs($this->boss)->post("/admin/reviews/$article->id/approve", ['submission' => $old])->assertSessionHas('error');
        $this->post("/admin/reviews/$article->id/approve")->assertSessionHas('error');
        $this->assertSame(ArticleStatus::Pending, $article->fresh()->status);
    }

    public function test_returning_needs_a_comment(): void
    {
        $article = $this->article('pending');
        $this->actingAs($this->boss);
        foreach (['', "  \n ", str_repeat('a', 2001), ['x']] as $note) {
            $this->review($article, 'return', ['note' => $note])->assertSessionHasErrors('note');
        }
        $this->assertSame(ArticleStatus::Pending, $article->fresh()->status);
    }

    public function test_an_article_without_sources_cannot_be_submitted_or_approved(): void
    {
        $draft = $this->article('draft', source: false);
        $this->actingAs($this->admin)->post("/admin/articles/$draft->id/submit")->assertSessionHas('error', fn ($text) => str_contains($text, 'at least one source'));
        $this->assertSame(ArticleStatus::Draft, $draft->fresh()->status);

        $pending = $this->article('pending', source: false);
        $this->actingAs($this->boss)->get("/admin/reviews/$pending->id")->assertSee('cannot be approved')->assertDontSee('/approve"', false);
        $this->review($pending, 'approve')->assertSessionHas('error');
        $this->assertSame(ArticleStatus::Pending, $pending->fresh()->status);
    }

    public function test_only_a_super_admin_can_review(): void
    {
        $article = $this->article('pending');
        $published = $this->article('published');
        $calls = [['get', '/admin/reviews'], ['get', "/admin/reviews/$article->id"], ['post', "/admin/reviews/$article->id/approve"], ['post', "/admin/reviews/$article->id/return"], ['patch', "/admin/articles/$published->id/unpublish"]];
        $input = ['note' => 'x', 'submission' => $article->latestSubmissionId()];

        foreach ($calls as [$method, $url]) {
            $this->$method($url, $input)->assertRedirect('/admin/login');
        }
        foreach ([$this->admin, $this->moderator] as $person) {
            $this->actingAs($person);
            foreach ($calls as [$method, $url]) {
                $this->$method($url, $input)->assertForbidden();
            }
        }
        $this->assertSame(['pending', 'published'], [$article->fresh()->status->value, $published->fresh()->status->value]);
        $this->assertSame(1, ArticleSubmissionHistory::count());
    }

    public function test_a_blocked_super_admin_cannot_review_and_a_blocked_author_cannot_submit(): void
    {
        $pending = $this->article('pending');
        $draft = $this->article('draft');
        foreach ([[$this->boss, "/admin/reviews/$pending->id/approve"], [$this->admin, "/admin/articles/$draft->id/submit"]] as [$person, $url]) {
            $person->forceFill(['is_active' => false])->save();
            $this->actingAs($person)->post($url, ['submission' => $pending->latestSubmissionId()])->assertRedirect('/admin/login');
        }
        $this->assertSame(['pending', 'draft'], [$pending->fresh()->status->value, $draft->fresh()->status->value]);
    }

    public function test_a_moderator_reads_submissions_but_changes_nothing(): void
    {
        $this->actingAs($this->moderator);
        foreach (['pending', 'returned', 'published'] as $status) {
            $article = $this->article($status);
            $this->get("/admin/articles/$article->id")->assertOk()->assertSee('Submission history')->assertDontSee("articles/$article->id/submit")->assertDontSee('Review article');
            foreach ([['post', 'submit'], ['get', 'edit'], ['patch', 'unpublish']] as [$method, $step]) {
                $this->$method("/admin/articles/$article->id/$step")->assertForbidden();
            }
            $this->put("/admin/articles/$article->id", $this->form())->assertForbidden();
            $this->delete("/admin/articles/$article->id")->assertForbidden();
        }
        $this->post('/admin/articles', $this->form())->assertForbidden();
        $this->post('/admin/articles/preview')->assertForbidden();
        $this->get('/admin/submissions')->assertForbidden();
        $draft = $this->article('draft');
        $this->get("/admin/articles/$draft->id")->assertForbidden();
        $this->get('/admin/articles')->assertOk()->assertDontSee($draft->title);
    }

    public static function hiddenStatuses(): array
    {
        return [['draft'], ['pending'], ['returned']];
    }

    #[DataProvider('hiddenStatuses')]
    public function test_an_admin_does_not_see_unpublished_work_of_others(string $status): void
    {
        $other = Admin::factory()->withRole(RoleName::Admin)->create();
        $article = $this->article($status, $other);
        $article->forceFill(['review_note' => 'Private note'])->save();
        $this->actingAs($this->admin);
        $url = "/admin/articles/$article->id";

        foreach (['', '/edit', '/pdf'] as $page) {
            $this->get($url.$page)->assertForbidden();
        }
        $this->post("$url/submit")->assertForbidden();
        $this->put($url, $this->form(['next' => 'submit']))->assertForbidden();
        foreach (['/admin/articles', '/admin/submissions', '/admin/dashboard', "/admin/articles?author=$other->id", "/admin/categories/$article->category_id", '/admin/reports?report=submissions'] as $page) {
            $this->get($page)->assertOk()->assertDontSee($article->title)->assertDontSee('Private note');
        }
        $this->assertSame($status, $article->fresh()->status->value);
    }

    public function test_reviewer_comments_of_published_articles_stay_private(): void
    {
        $article = $this->article('published', Admin::factory()->create());
        $article->histories()->create(['admin_id' => $this->boss->id, 'action' => 'returned', 'note' => 'Private note']);
        $this->actingAs($this->admin)->get("/admin/articles/$article->id")->assertOk()->assertDontSee('Private note')->assertDontSee('Submission history');
        $this->actingAs($this->moderator)->get("/admin/articles/$article->id")->assertSee('Private note');
        $this->actingAs($this->boss)->get("/admin/articles/$article->id")->assertSee('Private note');
    }

    public function test_a_published_article_moved_to_draft_needs_approval_again(): void
    {
        $article = $this->article('pending');
        $this->actingAs($this->boss);
        $this->review($article, 'approve');
        $first = $article->refresh()->published_at;
        $this->travel(2)->days();
        $this->actingAs($this->boss);
        $this->patch("/admin/articles/$article->id/unpublish")->assertSessionHas('status');
        $this->patch("/admin/articles/$article->id/unpublish")->assertSessionHas('error');
        $this->assertSame(ArticleStatus::Draft, $article->refresh()->status);
        $this->post("/admin/articles/$article->id/submit");
        $this->review($article, 'approve');
        $this->assertTrue($first->equalTo($article->refresh()->published_at), 'the first publication date is kept');
    }

    public function test_the_queue_can_be_searched_filtered_and_paged(): void
    {
        $other = Admin::factory()->withRole(RoleName::Admin)->create();
        foreach (range(1, 12) as $i) {
            $this->travel(1)->minutes();
            $this->article('pending', $i === 12 ? $other : null);
        }
        $this->article('draft');
        $this->actingAs($this->boss);
        $ids = fn (string $query) => $this->get("/admin/reviews?$query")->assertOk()->viewData('articles');
        $all = Article::where('status', 'pending')->orderBy('submitted_at')->get();

        $this->assertSame($all->take(10)->pluck('id')->all(), $ids('')->pluck('id')->all(), 'the longest waiting comes first');
        $this->assertSame([12, 2], [$ids('page=2')->total(), $ids('page=2')->count()]);
        $this->assertSame([$all->last()->id], $ids("submitter=$other->id")->pluck('id')->all());
        $this->assertSame([$all[3]->id], $ids('search='.urlencode($all[3]->title))->pluck('id')->all());
        $this->assertSame([$all[4]->id], $ids('category='.$all[4]->category_id)->pluck('id')->all());
        $this->assertCount(10, $ids('category=x&search[]=1&submitter=-1'));
    }

    public function test_my_submissions_shows_only_own_articles_and_filters_them(): void
    {
        foreach (['draft', 'draft', 'pending', 'returned', 'published'] as $status) {
            $this->article($status);
        }
        $this->article('returned', $this->boss);
        $this->actingAs($this->admin);
        foreach (['' => 5, 'draft' => 2, 'pending' => 1, 'returned' => 1, 'published' => 1, 'unknown' => 5] as $status => $count) {
            $this->assertSame($count, $this->get("/admin/submissions?status=$status")->assertOk()->viewData('articles')->total(), $status);
        }
    }

    public function test_the_preview_saves_nothing_and_shows_text_as_text(): void
    {
        $this->actingAs($this->admin);
        $bad = '<script>alert(1)</script>';
        foreach (['post', 'put'] as $method) {
            $this->$method('/admin/articles/preview', $this->form(['title' => $bad, 'content' => "## Part\n\n- $bad", 'sources' => [['title' => $bad, 'url' => 'javascript:alert(1)']]]))
                ->assertOk()->assertSee($bad)->assertDontSee($bad, false)->assertDontSee('href="javascript', false);
        }
        $this->post('/admin/articles/preview', ['title' => ['x'], 'sources' => 'x'])->assertOk()->assertSee('No title yet');
        $this->assertSame(0, Article::count());
    }

    public function test_the_history_cannot_be_changed(): void
    {
        $step = $this->article('pending')->histories()->first();
        $this->assertThrows(fn () => $step->update(['note' => 'x']), LogicException::class);
        $this->assertThrows(fn () => $step->delete(), LogicException::class);
    }

    public function test_comments_are_shown_as_text(): void
    {
        $article = $this->article('pending');
        $this->actingAs($this->boss);
        $this->review($article, 'return', ['note' => '<script>alert(2)</script>']);
        $this->actingAs($this->admin);
        foreach (["/admin/articles/$article->id", "/admin/articles/$article->id/edit", '/admin/submissions', '/admin/dashboard'] as $url) {
            $this->get($url)->assertOk()->assertDontSee('<script>alert(2)', false)->assertSee('<script>alert(2)');
        }
    }
}
