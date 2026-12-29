<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ActivityAction;
use App\Http\Controllers\Controller;
use App\Models\GameCategory;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Categories of games. Changing them needs "manage-categories", as for articles. */
class GameCategoryController extends Controller
{
    public function __construct(private ActivityLogger $activity) {}

    public function index(): View
    {
        return view('admin.games.categories', [
            'categories' => GameCategory::withCount(['games', 'games as deleted_games_count' => fn ($query) => $query->onlyTrashed()])->orderBy('name')->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.games.category', ['category' => new GameCategory(['name' => ''])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $in = $this->check($request);
        DB::transaction(function () use ($request, $in) {
            $category = GameCategory::create($in);
            $this->activity->log($request->user(), ActivityAction::GameCategoryCreate, $category, 'Created the game category "'.$category->name.'"');
        });

        return $this->done('The category was created.');
    }

    public function edit(GameCategory $category): View
    {
        return view('admin.games.category', ['category' => $category]);
    }

    /** The database gives the new name to every game of the category. */
    public function update(Request $request, GameCategory $category): RedirectResponse
    {
        $in = $this->check($request, $category);
        DB::transaction(function () use ($request, $category, $in) {
            $old = $category->name;
            $category->update($in);

            if ($category->wasChanged('name')) {
                $this->activity->log($request->user(), ActivityAction::GameCategoryUpdate, $category, 'Renamed the game category "'.$old.'" to "'.$category->name.'"');
            }
        });

        return $this->done('The category was saved.');
    }

    public function destroy(Request $request, GameCategory $category): RedirectResponse
    {
        $deleted = DB::transaction(function () use ($request, $category) {
            // locked, so no game can be added to the category in the meantime
            GameCategory::whereKey($category->id)->lockForUpdate()->first();

            if ($category->games()->withTrashed()->exists()) {
                return false;
            }

            $category->delete();
            $this->activity->log($request->user(), ActivityAction::GameCategoryDelete, $category, 'Deleted the game category "'.$category->name.'"');

            return true;
        });

        return $deleted ? $this->done('The category was deleted.') : redirect()->route('admin.games.categories.index')->with('error', 'This category still has games, some may be deleted ones. Move them to another category first.');
    }

    private function check(Request $request, ?GameCategory $category = null): array
    {
        return $request->validate(
            ['name' => ['required', 'string', 'min:2', 'max:30', 'regex:/^[\pL\pN][\pL\pN &\-]*$/u', Rule::unique(GameCategory::class)->ignore($category), Rule::notIn(['All', 'Multiplayer'])]],
            ['name.unique' => 'There is already a category with this name.', 'name.regex' => 'Use only letters, numbers, spaces, hyphens and “&”.', 'name.not_in' => 'The Game Library uses this name for a filter.'],
        );
    }

    private function done(string $message): RedirectResponse
    {
        return redirect()->route('admin.games.categories.index')->with('status', $message);
    }
}
