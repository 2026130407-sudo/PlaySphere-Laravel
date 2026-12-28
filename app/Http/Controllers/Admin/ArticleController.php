<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ActivityAction;
use App\Enums\ArticleStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ArticleRequest;
use App\Models\Admin;
use App\Models\Article;
use App\Models\ArticleCategory;
use App\Services\ActivityLogger;
use App\Services\ArticleContent;
use App\Services\ArticleFilters;
use App\Services\ArticleImages;
use App\Services\ArticleWorkflow;
use App\Services\SlugGenerator;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

/** Wellness articles. Who may do what is decided in App\Policies\ArticlePolicy. */
class ArticleController extends Controller
{
    public function __construct(private ActivityLogger $activity, private ArticleContent $content, private ArticleWorkflow $workflow, private ArticleImages $images) {}

    public function index(Request $request): View|RedirectResponse
    {
        Gate::authorize('viewAny', Article::class);
        $filters = ArticleFilters::fromRequest($request);

        $articles = $filters->query()->paginate(10)->appends($filters->active());

        // for example after the only article of the last page was deleted
        if ($articles->isEmpty() && $articles->currentPage() > 1) {
            return redirect()->to($articles->url($articles->lastPage()));
        }

        return view('admin.articles.index', [
            'articles' => $articles,
            'filters' => $filters->values,
            'active' => $filters->active(),
            'categories' => ArticleCategory::orderBy('name')->get(),
            'statuses' => ArticleStatus::casesFor($request->user()),
            'authors' => Admin::whereHas('articles', fn ($query) => $query->visibleTo($request->user()))->orderBy('name')->get(),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Article::class);

        return $this->form(null);
    }

    public function store(ArticleRequest $request, SlugGenerator $slugs): RedirectResponse
    {
        $article = $this->withPicture($request, function (?string $picture) use ($request, $slugs) {
            $article = new Article;
            $article->slug = $slugs->unique(Article::withTrashed(), $request->validated('title'), 'article', 120);
            $article->status = ArticleStatus::Draft;
            $article->author()->associate($request->user());
            $this->save($article, $request, $picture);
            $this->activity->log($request->user(), ActivityAction::ArticleCreate, $article, 'Created the article "'.$article->title.'" (draft)');

            return $this->submitIfAsked($article, $request);
        });

        return $this->saved($article, 'The article was saved as a draft.');
    }

    public function show(Request $request, Article $article): View
    {
        Gate::authorize('view', $article);
        $showHistory = $request->user()->can('viewHistory', $article);

        return view('admin.articles.show', [
            'article' => $article->load(['category', 'author', 'sources', ...($showHistory ? ['histories.admin'] : [])]),
            'showHistory' => $showHistory,
        ]);
    }

    /** The uploaded picture, for everyone who may read the article here. Players get theirs only after it is published. */
    public function image(Article $article): BinaryFileResponse
    {
        Gate::authorize('view', $article);

        return $this->images->response($article);
    }

    /** Shows what is typed in the form. Nothing is checked or saved. */
    public function preview(Request $request): View
    {
        Gate::authorize('create', Article::class);
        $text = fn (string $key, int $max) => is_string($request->input($key)) ? mb_substr(trim($request->input($key)), 0, $max) : '';

        return view('admin.articles.preview', [
            'title' => $text('title', 150),
            'intro' => $text('intro', 500),
            'body' => $this->content->toBlocks($text('content', 20000)),
            'category' => ArticleCategory::find((int) $text('category_id', 20))?->name,
            'sources' => array_slice(ArticleRequest::filledSources($request->input('sources')), 0, ArticleRequest::MAX_SOURCES),
        ]);
    }

    public function submit(Request $request, Article $article): RedirectResponse
    {
        Gate::authorize('submit', $article);
        $this->workflow->submit($article, $request->user());

        return $this->saved($article);
    }

    public function unpublish(Request $request, Article $article): RedirectResponse
    {
        Gate::authorize('unpublish', $article);
        $this->workflow->unpublish($article, $request->user());

        return redirect()->route('admin.articles.show', $article)->with('status', 'The article is a draft again and has to be approved before it is published again.');
    }

    public function edit(Article $article): View
    {
        Gate::authorize('update', $article);

        return $this->form($article->load('sources'));
    }

    public function update(ArticleRequest $request, Article $article): RedirectResponse
    {
        $article = $this->withPicture($request, function (?string $picture) use ($request, $article) {
            $article = $this->locked($article, 'update');
            $this->save($article, $request, $picture);
            $this->activity->log($request->user(), ActivityAction::ArticleUpdate, $article, 'Edited the article "'.$article->title.'"');

            return $this->submitIfAsked($article, $request);
        });

        return $this->saved($article, $article->status === ArticleStatus::Returned
            ? 'Your corrections were saved. Submit the article again when it is ready.'
            : 'The article was saved.');
    }

    /** Moves the article to the bin. Nothing is erased, not even its sources. */
    public function destroy(Request $request, Article $article): RedirectResponse
    {
        DB::transaction(function () use ($request, $article) {
            $article = $this->locked($article, 'delete');
            $article->delete();
            $this->activity->log($request->user(), ActivityAction::ArticleDelete, $article, 'Moved the article "'.$article->title.'" to the bin');
        });

        return redirect()->route('admin.articles.index')->with('status', 'The article was moved to the bin. It can be restored from there.');
    }

    public function bin(Request $request): View
    {
        Gate::authorize('create', Article::class);
        $admin = $request->user();

        return view('admin.articles.bin', [
            'articles' => Article::onlyTrashed()->with(['category', 'author'])
                // the same rule as ArticlePolicy::restore, as a query
                ->when($admin->cannot('edit-all-articles'), fn ($query) => $query
                    ->where('admin_id', $admin->id)->where('status', ArticleStatus::Draft))
                ->latest('deleted_at')->latest('id')->paginate(10),
        ]);
    }

    public function restore(Request $request, Article $article): RedirectResponse
    {
        Gate::authorize('restore', $article);

        if ($article->trashed()) {
            DB::transaction(function () use ($request, $article) {
                $article->restore();
                $this->activity->log($request->user(), ActivityAction::ArticleRestore, $article, 'Restored the article "'.$article->title.'" ('.$article->status->value.')');
            });
        }

        return redirect()->route('admin.articles.show', $article)->with('status', 'The article was restored as '.$article->status->value.'.');
    }

    /** The article as it is now, not as it was when the page was opened, and safe from changes by others until the end. */
    private function locked(Article $article, string $ability): Article
    {
        $article = Article::lockForUpdate()->findOrFail($article->id);
        Gate::authorize($ability, $article);

        return $article;
    }

    private function submitIfAsked(Article $article, ArticleRequest $request): Article
    {
        if ($request->submits()) {
            Gate::authorize('submit', $article);
            $this->workflow->submit($article, $request->user());
        }

        return $article;
    }

    private function saved(Article $article, string $message = ''): RedirectResponse
    {
        return redirect()->route('admin.articles.show', $article)->with('status', $article->status === ArticleStatus::Pending
            ? 'The article was submitted for review. You will get a notification when it has been reviewed.'
            : $message);
    }

    private function form(?Article $article): View
    {
        $sources = $article ? $article->sources->map->only(['title', 'url'])->all() : [];

        return view('admin.articles.form', [
            'article' => $article,
            'categories' => ArticleCategory::orderBy('name')->get(),
            'content' => $article ? $this->content->toText($article->body) : '',
            // after an error the rows the administrator typed are shown again
            'sources' => session()->hasOldInput() ? ArticleRequest::filledSources(old('sources')) : $sources,
        ]);
    }

    /** Stores the new picture first. If saving the article then fails, the picture is removed again. */
    private function withPicture(ArticleRequest $request, Closure $save): Article
    {
        $picture = $request->hasFile('image') ? $this->images->store($request->file('image')) : null;

        try {
            return DB::transaction(fn () => $save($picture));
        } catch (Throwable $problem) {
            $this->images->delete($picture);
            throw $problem;
        }
    }

    /** Writes the checked form values and replaces the list of sources. Must run inside a transaction. */
    private function save(Article $article, ArticleRequest $request, ?string $picture): void
    {
        $data = $request->validated();

        if ($picture || $request->boolean('remove_image')) {
            $old = $article->image_path;
            $article->image_path = $picture;
            DB::afterCommit(fn () => $this->images->delete($old));
        }

        $article->fill([
            'title' => $data['title'],
            'category_id' => $data['category_id'],
            'intro' => $data['intro'],
            'body' => $this->content->toBlocks($data['content']),
        ]);

        $article->save();
        $article->sources()->delete();

        foreach ($data['sources'] as $i => $source) {
            $article->sources()->create($source + ['position' => $i + 1]);
        }

        // shows the article as just edited when only its sources changed
        $article->touch();
    }
}
