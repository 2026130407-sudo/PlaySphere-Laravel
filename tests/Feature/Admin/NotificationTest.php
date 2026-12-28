<?php

namespace Tests\Feature\Admin;

use App\Enums\RoleName;
use App\Models\Admin;
use App\Models\AdminNotification;
use App\Models\Article;
use Tests\AdminTestCase;

class NotificationTest extends AdminTestCase
{
    private Admin $boss;

    private Admin $admin;

    private Article $article;

    protected function setUp(): void
    {
        parent::setUp();
        $this->boss = Admin::factory()->withRole(RoleName::SuperAdmin)->create()->fresh();
        $this->admin = Admin::factory()->withRole(RoleName::Admin)->create()->fresh();
        $this->article = Article::factory()->for($this->admin, 'author')->create(['title' => 'Naps']);
        $this->article->sources()->create(['title' => 'S', 'url' => 'https://example.org', 'position' => 1]);
    }

    private function submit(): void
    {
        $this->actingAs($this->admin)->post("/admin/articles/{$this->article->id}/submit");
    }

    private function review(string $decision): void
    {
        $this->actingAs($this->boss)->post("/admin/reviews/{$this->article->id}/$decision", ['note' => 'Fix it', 'submission' => $this->article->latestSubmissionId()]);
    }

    public function test_every_step_informs_the_right_people(): void
    {
        $second = Admin::factory()->for($this->boss->role, 'role')->create();
        Admin::factory()->for($this->boss->role, 'role')->blocked()->create();
        Admin::factory()->withRole(RoleName::Moderator)->create();

        $sent = function (): array {
            $list = AdminNotification::orderBy('id')->get()->map(fn ($n) => [$n->admin_id, $n->type->value])->all();
            AdminNotification::query()->delete();

            return $list;
        };
        $received = [[$this->admin->id, 'submission_received'], [$this->boss->id, 'review_needed'], [$second->id, 'review_needed']];

        $this->submit();
        $this->assertSame($received, $sent());
        $this->review('return');
        $this->assertSame([[$this->admin->id, 'returned']], $sent());
        $this->submit();
        $this->assertStringContainsString('again after corrections', AdminNotification::where('admin_id', $this->boss->id)->value('message'));
        $this->assertSame($received, $sent());
        $this->review('approve');
        $this->assertSame([[$this->admin->id, 'approved']], $sent());
        $this->review('approve');
        $this->assertSame([], $sent(), 'a refused step sends nothing');
    }

    public function test_the_list_the_indicator_and_the_links(): void
    {
        $this->submit();
        $this->actingAs($this->boss)->get('/admin/dashboard')->assertSee('Notifications, 1 unread');
        $note = $this->boss->notifications()->sole();
        $this->get('/admin/notifications')->assertOk()->assertSee('submitted &quot;Naps&quot; for review', false);
        $this->patch("/admin/notifications/$note->id/open")->assertRedirect("/admin/reviews/{$this->article->id}");
        $this->assertNotNull($note->fresh()->read_at);
        $this->get('/admin/dashboard')->assertSee('Notifications, 0 unread');

        $this->review('return');
        $this->patch("/admin/notifications/$note->id/open")->assertRedirect("/admin/articles/{$this->article->id}");

        $this->actingAs($this->admin);
        [$first, $last] = $this->admin->notifications()->orderBy('id')->get()->all();
        $this->from('/admin/notifications')->patch("/admin/notifications/$first->id/read")->assertRedirect('/admin/notifications');
        $this->assertSame([false, true], [$first->fresh()->read_at === null, $last->fresh()->read_at === null]);
        $this->patch('/admin/notifications/read');
        $this->assertSame(0, $this->admin->notifications()->whereNull('read_at')->count());

        $this->article->delete();
        $this->get('/admin/notifications')->assertOk()->assertDontSee('Open article');
        $this->patch("/admin/notifications/$last->id/open")->assertRedirect('/admin/notifications')->assertSessionHas('error');
    }

    public function test_nobody_reaches_the_notifications_of_others(): void
    {
        $this->submit();
        $note = $this->boss->notifications()->sole();
        $this->actingAs($this->admin)->get('/admin/notifications')->assertDontSee($note->message);
        $this->patch("/admin/notifications/$note->id/open")->assertNotFound();
        $this->patch("/admin/notifications/$note->id/read")->assertNotFound();
        $this->patch('/admin/notifications/read');
        $this->assertNull($note->fresh()->read_at);
        $this->post('/admin/logout');
        $this->get('/admin/notifications')->assertRedirect('/admin/login');
        $this->patch("/admin/notifications/$note->id/read")->assertRedirect('/admin/login');
    }

    public function test_the_author_is_told_what_a_super_admin_does_with_the_article(): void
    {
        $this->actingAs($this->boss)->post("/admin/articles/{$this->article->id}/submit");
        $this->assertEqualsCanonicalizing([$this->admin->id, $this->boss->id], AdminNotification::where('type', 'submission_received')->pluck('admin_id')->all());

        $this->review('approve');
        AdminNotification::query()->delete();
        $this->actingAs($this->boss)->patch("/admin/articles/{$this->article->id}/unpublish");
        $this->assertSame([[$this->admin->id, 'unpublished']], AdminNotification::all()->map(fn ($n) => [$n->admin_id, $n->type->value])->all());
        $this->actingAs($this->admin)->get('/admin/notifications')->assertOk()->assertSee('was changed back to a draft');
    }
}
