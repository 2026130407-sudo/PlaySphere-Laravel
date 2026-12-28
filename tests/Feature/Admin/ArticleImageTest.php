<?php

namespace Tests\Feature\Admin;

use App\Enums\ArticleStatus;
use App\Enums\RoleName;
use App\Models\Admin;
use App\Models\Article;
use App\Models\ArticleCategory;
use App\Services\ArticleWorkflow;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\AdminTestCase;

class ArticleImageTest extends AdminTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    private function admin(RoleName $role = RoleName::Admin): Admin
    {
        $admin = Admin::factory()->withRole($role)->create();
        $this->actingAs($admin);

        return $admin;
    }

    private function form(array $changes = []): array
    {
        return $changes + ['title' => 'Calm evenings', 'category_id' => ArticleCategory::factory()->create()->id, 'intro' => 'How to end the day.', 'content' => 'Some text.', 'sources' => [['title' => 'One', 'url' => 'https://example.org/1']]];
    }

    private function files(): array
    {
        return Storage::disk('local')->allFiles('article-images');
    }

    public function test_a_picture_is_stored_again_shown_replaced_and_removed(): void
    {
        $this->admin();
        $this->get('/admin/articles/create')->assertOk()->assertSee('enctype="multipart/form-data"', false);
        $this->post('/admin/articles', $this->form(['image' => UploadedFile::fake()->image('my cat.jpg', 2000, 1125)]))->assertSessionHasNoErrors()->assertRedirect();
        $article = Article::sole();
        $this->assertMatchesRegularExpression('~^article-images/[A-Za-z0-9]{32}\.webp$~', $article->image_path);
        $this->assertSame([1280, 720, IMAGETYPE_WEBP], array_slice(getimagesize(Storage::disk('local')->path($article->image_path)), 0, 3));
        $this->get("/admin/articles/$article->id")->assertOk()->assertSee("/admin/articles/$article->id/image", false);
        $this->get("/admin/articles/$article->id/image")->assertOk()->assertHeader('Content-Type', 'image/webp');

        // saving without a new picture keeps the old one
        $this->put("/admin/articles/$article->id", $this->form())->assertSessionHasNoErrors();
        $this->assertSame($article->image_path, $article->fresh()->image_path);

        $this->put("/admin/articles/$article->id", $this->form(['image' => UploadedFile::fake()->image('b.png', 800, 450)]))->assertSessionHasNoErrors();
        $this->assertSame([$article->fresh()->image_path], $this->files());
        $this->assertNotSame($article->image_path, $article->fresh()->image_path);

        $this->put("/admin/articles/$article->id", $this->form(['remove_image' => '1']))->assertSessionHasNoErrors();
        $this->assertSame([null, []], [$article->fresh()->image_path, $this->files()]);
        $this->get("/admin/articles/$article->id")->assertOk()->assertSee('assets/images/hero.svg', false);
        $this->get("/admin/articles/$article->id/image")->assertNotFound();
    }

    public static function badFiles(): array
    {
        return [
            'program' => [fn () => UploadedFile::fake()->createWithContent('a.jpg', '<?php echo 1;')],
            'svg' => [fn () => UploadedFile::fake()->createWithContent('a.svg', '<svg xmlns="http://www.w3.org/2000/svg" width="800" height="450"><script>alert(1)</script></svg>')],
            'gif' => [fn () => UploadedFile::fake()->image('a.gif', 800, 450)],
            'too small' => [fn () => UploadedFile::fake()->image('a.jpg', 639, 360)],
            'too many pixels' => [fn () => UploadedFile::fake()->image('a.png', 4001, 400)],
            'too large' => [fn () => UploadedFile::fake()->image('a.jpg', 800, 450)->size(4097)],
            'damaged' => [fn () => UploadedFile::fake()->createWithContent('a.png', substr(UploadedFile::fake()->image('x.png', 800, 450)->getContent(), 0, 60))],
            'text' => [fn () => 'article-images/other.webp'],
        ];
    }

    #[DataProvider('badFiles')]
    public function test_other_files_are_refused_and_nothing_is_saved(\Closure $file): void
    {
        $this->admin();
        $this->from('/admin/articles/create')->post('/admin/articles', $this->form(['image' => $file()]))->assertRedirect('/admin/articles/create')->assertSessionHasErrors('image');
        $this->assertSame([0, []], [Article::count(), $this->files()]);
        $this->followingRedirects()->from('/admin/articles/create')->post('/admin/articles', $this->form(['image' => $file()]))->assertOk()->assertSee('id="image-error"', false)->assertSee('Calm evenings');
    }

    public function test_a_new_picture_disappears_when_the_article_cannot_be_saved(): void
    {
        $this->admin();
        $article = Article::factory()->create(['status' => ArticleStatus::Published]);
        $this->put("/admin/articles/$article->id", $this->form(['image' => UploadedFile::fake()->image('a.jpg', 800, 450)]))->assertForbidden();
        $this->assertSame([], $this->files());

        Article::saving(fn () => throw new \RuntimeException('database problem'));
        $this->post('/admin/articles', $this->form(['image' => UploadedFile::fake()->image('a.jpg', 800, 450)]))->assertStatus(500);
        $this->assertSame([], $this->files());
    }

    public function test_players_see_the_picture_only_when_the_article_is_published(): void
    {
        $boss = $this->admin(RoleName::SuperAdmin);
        $this->post('/admin/articles', $this->form(['image' => UploadedFile::fake()->image('a.jpg', 800, 450), 'next' => 'submit']))->assertSessionHasNoErrors();
        $article = Article::sole();
        $this->get("/articles/$article->slug/image")->assertNotFound();
        $this->get("/admin/reviews/$article->id")->assertOk()->assertSee("/admin/articles/$article->id/image", false);
        app(ArticleWorkflow::class)->approve($article, $boss, $article->latestSubmissionId());
        $this->get("/articles/$article->slug/image")->assertOk()->assertHeader('Content-Type', 'image/webp');
        $this->get("/articles/$article->slug")->assertOk()->assertSee("/articles/$article->slug/image?v=", false);

        // a moderator may read published articles, but another author's draft stays closed
        $draft = Article::factory()->create(['status' => ArticleStatus::Draft, 'image_path' => $article->image_path]);
        $this->admin(RoleName::Moderator);
        $this->get("/admin/articles/$article->id/image")->assertOk();
        $this->get("/admin/articles/$draft->id/image")->assertForbidden();
    }
}
