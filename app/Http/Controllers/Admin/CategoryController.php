<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ActivityAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CategoryRequest;
use App\Models\ArticleCategory;
use App\Services\ActivityLogger;
use App\Services\SlugGenerator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** Article categories. The routes only let administrators with "manage-categories" in. */
class CategoryController extends Controller
{
    public function __construct(private ActivityLogger $activity) {}

    public function index(): View
    {
        return view('admin.categories.index', [
            'categories' => ArticleCategory::withCount([
                'articles',
                'articles as deleted_articles_count' => fn ($query) => $query->onlyTrashed(),
            ])->orderBy('name')->paginate(10),
        ]);
    }

    public function create(): View
    {
        return view('admin.categories.form', ['category' => new ArticleCategory(['name' => ''])]);
    }

    public function store(CategoryRequest $request, SlugGenerator $slugs): RedirectResponse
    {
        DB::transaction(function () use ($request, $slugs) {
            $name = $request->validated('name');
            $category = ArticleCategory::create([
                'name' => $name,
                'slug' => $slugs->unique(ArticleCategory::query(), $name, 'category', 80),
            ]);
            $this->activity->log($request->user(), ActivityAction::CategoryCreate, $category, 'Created the category "'.$name.'"');
        });

        return redirect()->route('admin.categories.index')->with('status', 'The category was created.');
    }

    public function show(ArticleCategory $category): View
    {
        return view('admin.categories.show', [
            'category' => $category,
            // counted for everyone, the list below has only the articles this administrator may read
            'total' => $category->articles()->count(),
            'deletedCount' => $category->articles()->onlyTrashed()->count(),
            'articles' => $category->articles()->visibleTo(request()->user())->with('author')->latest('updated_at')->latest('id')->paginate(10),
        ]);
    }

    public function edit(ArticleCategory $category): View
    {
        return view('admin.categories.form', ['category' => $category]);
    }

    /** The slug stays the same when a category is renamed, so existing links keep working. */
    public function update(CategoryRequest $request, ArticleCategory $category): RedirectResponse
    {
        DB::transaction(function () use ($request, $category) {
            $old = $category->name;
            $category->update($request->validated());

            if ($category->wasChanged('name')) {
                $this->activity->log($request->user(), ActivityAction::CategoryUpdate, $category, 'Renamed the category "'.$old.'" to "'.$category->name.'"');
            }
        });

        return redirect()->route('admin.categories.index')->with('status', 'The category was saved.');
    }

    public function destroy(ArticleCategory $category): RedirectResponse
    {
        $deleted = DB::transaction(function () use ($category) {
            // locked, so no article can be added to the category in the meantime
            ArticleCategory::whereKey($category->id)->lockForUpdate()->first();

            // articles in the bin count too, otherwise they could not be restored
            if ($category->articles()->withTrashed()->exists()) {
                return false;
            }

            $category->delete();
            $this->activity->log(request()->user(), ActivityAction::CategoryDelete, $category, 'Deleted the category "'.$category->name.'"');

            return true;
        });

        return redirect()->route('admin.categories.index')->with($deleted
            ? ['status' => 'The category was deleted.']
            : ['error' => 'This category still has articles, some may be in the bin. Move them to another category first.']);
    }
}
