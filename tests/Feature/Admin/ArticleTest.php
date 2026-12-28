<?php

namespace Tests\Feature\Admin;

use App\Enums\ArticleStatus;
use App\Enums\RoleName;
use App\Models\Admin;
use App\Models\AdminActivityLog;
use App\Models\Article;
use App\Models\ArticleCategory;
use App\Models\ArticleSource;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\AdminTestCase;

class ArticleTest extends AdminTestCase
{
    private function admin(RoleName $role): Admin
    {
        $admin = Admin::factory()->withRole($role)->create();
        $this->actingAs($admin);

        return $admin;
    }

    /** A complete, correct form. */
    private function form(array $changes = []): array
    {
        return $changes + [
            'title' => 'Calm evenings',
            'category_id' => ArticleCategory::factory()->create()->id,
            'intro' => 'How to end the day.',
            'content' => "First part.\n\n## Before bed\n\n- Dim the lights\n- Read\n\n! Keep it short.",
            'sources' => [['title' => 'One', 'url' => 'https://example.org/1'], ['title' => 'Two', 'url' => 'http://example.org/2']],
        ];
    }

    public function test_an_admin_can_create_view_edit_and_delete_a_draft(): void
    {
        $admin = $this->admin(RoleName::Admin);
        $this->get('/admin/articles/create')->assertOk()->assertDontSee('name="status"', false);

        $this->post('/admin/articles', $this->form())->assertSessionHasNoErrors();
        $article = Article::sole();
        $this->assertSame(['calm-evenings', ArticleStatus::Draft, $admin->id, null], [$article->slug, $article->status, $article->admin_id, $article->published_at]);
        $this->assertSame(['paragraph', 'heading', 'list', 'tip'], array_column($article->body, 'type'));
        $this->assertSame(['Dim the lights', 'Read'], $article->body[2]['items']);
        $this->assertSame(['One', 'Two'], $article->sources->pluck('title')->all());

        $this->get("/admin/articles/$article->id")->assertOk()->assertSee('Before bed')->assertSee('https://example.org/1')->assertSee('Draft');
        $this->get("/admin/articles/$article->id/edit")->assertOk()->assertSee('- Dim the lights')->assertSee('http://example.org/2');

        $this->put("/admin/articles/$article->id", $this->form(['title' => 'Calm nights', 'sources' => [['title' => 'Three', 'url' => 'https://example.org/3']]]))
            ->assertRedirect("/admin/articles/$article->id")->assertSessionHasNoErrors();
        $article->refresh();
        $this->assertSame(['Calm nights', 'calm-evenings', $admin->id], [$article->title, $article->slug, $article->admin_id]);
        $this->assertSame(['Three'], $article->sources->pluck('title')->all());

        $this->delete("/admin/articles/$article->id")->assertRedirect('/admin/articles');
        $this->assertSoftDeleted($article);
        $this->get("/admin/articles/$article->id")->assertNotFound();
        $this->get('/admin/articles')->assertDontSee('Calm nights');
        $this->assertSame(['article.create', 'article.update', 'article.delete'], AdminActivityLog::orderBy('id')->pluck('action')->all());
    }

    public function test_a_deleted_article_is_restored_complete(): void
    {
        $this->admin(RoleName::SuperAdmin);
        $this->post('/admin/articles', $this->form())->assertSessionHasNoErrors();
        $article = Article::sole();
        $article->forceFill(['status' => ArticleStatus::Published])->save();
        $this->delete("/admin/articles/$article->id");
        $this->get('/admin/articles/bin')->assertOk()->assertSee('Calm evenings');

        $this->patch("/admin/articles/$article->id/restore")->assertRedirect("/admin/articles/$article->id");
        $article->refresh();
        $this->assertFalse($article->trashed());
        $this->assertSame(ArticleStatus::Published, $article->status);
        $this->assertCount(2, $article->sources);
        $this->get('/admin/articles/bin')->assertSee('The bin is empty');

        $this->patch("/admin/articles/$article->id/restore")->assertRedirect();
        $this->assertSame(1, AdminActivityLog::where('action', 'article.restore')->count());
    }

    public function test_the_status_cannot_be_chosen_in_a_form_by_anyone(): void
    {
        foreach ([RoleName::Admin, RoleName::SuperAdmin] as $role) {
            $article = Article::factory()->for($this->admin($role), 'author')->create();
            foreach (['published', 'pending', 'returned', 'draft'] as $status) {
                $this->post('/admin/articles', $this->form(['status' => $status]))->assertSessionHasErrors('status');
                $this->put("/admin/articles/$article->id", $this->form(['status' => $status]))->assertSessionHasErrors('status');
            }
            $this->assertSame(ArticleStatus::Draft, $article->fresh()->status);
        }
        $this->assertSame(2, Article::count());
    }

    public function test_submitting_and_published_articles_need_a_source_but_a_draft_does_not(): void
    {
        $this->admin(RoleName::SuperAdmin);
        $empty = ['sources' => [['title' => '', 'url' => '']]];
        $this->post('/admin/articles', $this->form(['next' => 'submit'] + $empty))->assertSessionHasErrors('sources');
        $this->assertSame(0, Article::count());
        $this->post('/admin/articles', $this->form($empty))->assertSessionHasNoErrors();
        $this->assertCount(0, Article::sole()->sources);
        $published = Article::factory()->published()->create();
        $this->put("/admin/articles/$published->id", $this->form($empty))->assertSessionHasErrors('sources');
    }

    public static function invalidInput(): array
    {
        $source = fn (string $title, string $url) => ['sources' => [['title' => $title, 'url' => $url]]];

        return [
            'no title' => [['title' => ''], 'title'],
            'long title' => [['title' => str_repeat('a', 151)], 'title'],
            'title is a list' => [['title' => ['x']], 'title'],
            'no category' => [['category_id' => ''], 'category_id'],
            'unknown category' => [['category_id' => 999999], 'category_id'],
            'no introduction' => [['intro' => ''], 'intro'],
            'long introduction' => [['intro' => str_repeat('a', 501)], 'intro'],
            'no content' => [['content' => ''], 'content'],
            'only a heading' => [['content' => '## Heading'], 'content'],
            'only a mark' => [['content' => "- \n\n!"], 'content'],
            'content is a list' => [['content' => ['x']], 'content'],
            'source without link' => [$source('Title', ''), 'sources.0.url'],
            'source without title' => [$source('', 'https://example.org'), 'sources.0.title'],
            'script as link' => [$source('Title', 'javascript:alert(1)'), 'sources.0.url'],
            'incomplete link' => [$source('Title', 'example'), 'sources.0.url'],
            'too many sources' => [['sources' => array_fill(0, 21, ['title' => 'T', 'url' => 'https://example.org'])], 'sources'],
        ];
    }

    #[DataProvider('invalidInput')]
    public function test_invalid_input_is_refused_and_nothing_is_changed(array $changes, string $field): void
    {
        $admin = $this->admin(RoleName::Admin);
        $article = Article::factory()->for($admin, 'author')->create();
        $before = $article->fresh()->getAttributes();

        $this->post('/admin/articles', $this->form($changes))->assertSessionHasErrors($field);
        $this->put("/admin/articles/$article->id", $this->form($changes))->assertSessionHasErrors($field);
        $this->assertSame(1, Article::count());
        $this->assertSame($before, $article->fresh()->getAttributes());
        $this->assertSame(0, ArticleSource::count());
    }

    public function test_after_an_error_the_form_keeps_what_was_typed(): void
    {
        $this->admin(RoleName::Admin);
        // keys 4 and 7: rows in between were removed, and one row is empty
        $sources = [4 => ['title' => '', 'url' => ''], 7 => ['title' => 'Kept source', 'url' => 'wrong']];
        $this->followingRedirects()->from('/admin/articles/create')->post('/admin/articles', $this->form(['title' => 'Kept title', 'sources' => $sources]))
            ->assertOk()->assertSee('Kept title')->assertSee('Kept source')->assertSee('name="sources[0][title]"', false)
            ->assertSee('The link of source 1 must start with');
    }

    public function test_hidden_fields_cannot_change_the_author_or_slug(): void
    {
        $admin = $this->admin(RoleName::Admin);
        $other = Admin::factory()->create();
        $this->post('/admin/articles', $this->form(['admin_id' => $other->id, 'slug' => 'chosen', 'published_at' => '2020-01-01']));
        $article = Article::sole();
        $this->assertSame([$admin->id, 'calm-evenings', null], [$article->admin_id, $article->slug, $article->published_at]);
    }

    public function test_a_title_can_be_used_again_also_when_the_first_article_is_in_the_bin(): void
    {
        $this->admin(RoleName::Admin);
        $this->post('/admin/articles', $this->form());
        Article::sole()->delete();
        $this->post('/admin/articles', $this->form())->assertSessionHasNoErrors();
        $this->assertSame('calm-evenings-2', Article::sole()->slug);
    }

    public function test_text_is_shown_as_text_and_never_as_code(): void
    {
        $this->admin(RoleName::Admin);
        $bad = '<script>alert(1)</script>';
        $this->post('/admin/articles', $this->form(['title' => $bad, 'intro' => $bad, 'content' => $bad, 'sources' => [['title' => $bad, 'url' => 'https://example.org']]]));
        $id = Article::sole()->id;
        foreach (['/admin/articles', "/admin/articles/$id", "/admin/articles/$id/edit"] as $url) {
            $this->get($url)->assertOk()->assertDontSee($bad, false)->assertSee($bad);
        }
    }

    public function test_an_admin_can_only_change_their_own_drafts(): void
    {
        $admin = $this->admin(RoleName::Admin);
        $articles = [
            Article::factory()->for(Admin::factory(), 'author')->create(),
            Article::factory()->for($admin, 'author')->published()->create(),
            Article::factory()->create(),
        ];

        foreach ($articles as $article) {
            $url = "/admin/articles/$article->id";
            // published articles can be read, drafts of others cannot
            $article->status === ArticleStatus::Published
                ? $this->get($url)->assertOk()->assertDontSee("$url/edit")
                : $this->get($url)->assertForbidden();
            $this->get("$url/edit")->assertForbidden();
            $this->put($url, $this->form())->assertForbidden();
            $this->delete($url)->assertForbidden();
            $this->assertNotSoftDeleted($article);
            $article->delete();
            $this->patch("$url/restore")->assertForbidden();
            $this->assertSoftDeleted($article);
        }
        $this->get('/admin/articles/bin')->assertOk()->assertSee('The bin is empty');

        $own = Article::factory()->for($admin, 'author')->create();
        $own->delete();
        $this->get('/admin/articles/bin')->assertSee($own->title);
        $this->patch("/admin/articles/$own->id/restore")->assertRedirect();
        $this->assertNotSoftDeleted($own);
    }

    public function test_a_super_admin_can_change_every_article_and_the_author_stays(): void
    {
        $this->admin(RoleName::SuperAdmin);
        $author = Admin::factory()->create();
        $article = Article::factory()->for($author, 'author')->published()->create();
        $this->put("/admin/articles/$article->id", $this->form())->assertSessionHasNoErrors();
        $this->assertSame(ArticleStatus::Published, $article->fresh()->status);
        $this->assertSame([$author->id, 'Calm evenings'], [$article->fresh()->admin_id, $article->fresh()->title]);
        $this->delete("/admin/articles/$article->id")->assertRedirect();
        $this->assertSoftDeleted($article);
    }

    public function test_moderators_can_only_read_and_guests_see_nothing(): void
    {
        $article = Article::factory()->published()->create();
        $url = "/admin/articles/$article->id";
        $read = [['get', '/admin/articles'], ['get', $url]];
        $write = [['get', '/admin/articles/create'], ['post', '/admin/articles'], ['get', "$url/edit"], ['put', $url], ['delete', $url], ['get', '/admin/articles/bin'], ['patch', "$url/restore"]];

        foreach ([...$read, ...$write] as [$method, $address]) {
            $this->$method($address)->assertRedirect('/admin/login');
        }
        $this->admin(RoleName::Moderator);
        foreach ($read as [$method, $address]) {
            $this->$method($address)->assertOk()->assertDontSee('New article')->assertDontSee('data-action=', false);
        }
        foreach ($write as [$method, $address]) {
            $this->$method($address)->assertForbidden();
        }
        $this->assertNotSoftDeleted($article);
    }
}
