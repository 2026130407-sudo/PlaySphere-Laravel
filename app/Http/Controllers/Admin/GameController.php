<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ActivityAction;
use App\Enums\Difficulty;
use App\Enums\GameSource;
use App\Enums\GameStatus;
use App\Enums\VersionStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\GameRequest;
use App\Models\AdminActivityLog;
use App\Models\Game;
use App\Models\GameCategory;
use App\Models\GameProvider;
use App\Services\Games\GameFilters;
use App\Services\Games\GameImages;
use App\Services\Games\GameManager;
use App\Services\Games\GameVersions;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/** Game Management: the overview, the list, and the pages of one game. */
class GameController extends Controller
{
    public function __construct(private GameManager $manager, private GameImages $images) {}

    public function overview(Request $request): View
    {
        $count = Game::query()->toBase()->selectRaw('source, status, COUNT(*) AS n')->groupBy('source', 'status')->get();

        return view('admin.games.overview', [
            'total' => $count->sum('n'),
            'sources' => array_map(fn (GameSource $source) => [$source, $count->where('source', $source->value)->sum('n')], GameSource::cases()),
            'statuses' => array_map(fn (GameStatus $status) => [$status, $count->where('status', $status->value)->sum('n')], GameStatus::cases()),
            'newest' => Game::with('creator')->whereNotNull('created_by')->orderByDesc('created_at')->orderByDesc('position')->limit(5)->get(),
            'logs' => $this->activityOf($request)->limit(8)->get(),
        ]);
    }

    public function index(Request $request): View
    {
        $filters = GameFilters::fromRequest($request);

        return view('admin.games.index', [
            'games' => $filters->query()->paginate(12)->appends($filters->active()),
            'filters' => $filters->values,
            'active' => $filters->active(),
            'categories' => GameCategory::orderBy('name')->pluck('name', 'name')->all(),
        ]);
    }

    /** What happened in Game Management. The entries are the same as in the activity log. */
    public function activity(Request $request): View
    {
        $game = is_string($request->query('game')) ? mb_substr($request->query('game'), 0, 40) : '';

        return view('admin.games.activity', [
            'logs' => $this->activityOf($request)->when($game !== '', fn ($query) => $query->where('subject_code', $game))->paginate(20)->appends(array_filter(['game' => $game])),
            'game' => $game !== '' ? Game::withTrashed()->find($game) : null,
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Game::class);

        return $this->form(null);
    }

    public function store(GameRequest $request, GameVersions $versions): RedirectResponse|JsonResponse
    {
        $game = $this->withPictures($request, fn (array $pictures) => $this->manager->create([
            'details' => $request->details(), 'source' => $request->source(), 'url' => $request->validated('external_url'),
            'embed_title' => $request->validated('embed_title'), 'pictures' => $pictures,
        ], $request->user()));

        if ($request->source() === GameSource::Upload) {
            $version = $versions->upload($game, $request->file('package'), $request->user());

            return $this->answer($request, $game, $version->status === VersionStatus::Ready
                ? ['status' => 'The ZIP file was checked and stored. Preview the game before you publish it.']
                : ['error' => 'The game was saved, but its ZIP file was refused. The reasons are below; upload a corrected ZIP file there.']);
        }

        return $this->answer($request, $game, ['status' => 'The game was saved. Preview it before you publish it.']);
    }

    public function show(Request $request, Game $game): View
    {
        Gate::authorize('view', $game);
        $plays = DB::table('game_plays')->where('game', $game->code);

        return view('admin.games.show', [
            'game' => $game->load(['activeVersion', 'provider', 'creator', 'editor', 'publisher', 'versions.uploader']),
            'missing' => $game->status->isPublishable() ? $this->manager->missing($game) : [],
            'amounts' => GameManager::amounts($game),
            'history' => [
                'Times opened' => (clone $plays)->where('counted', true)->count(),
                'Players' => (clone $plays)->distinct()->count('user_id'),
                'Completed' => DB::table('game_completions')->where('game', $game->code)->count(),
                'Rewards given' => DB::table('reward_transactions')->where('ref', 'like', 'game:'.$game->code.':%')->count(),
            ],
            'logs' => $this->activityOf($request)->where('subject_code', $game->code)->limit(8)->get(),
        ]);
    }

    public function edit(Game $game): View
    {
        Gate::authorize('update', $game);

        return $this->form($game);
    }

    public function update(GameRequest $request, Game $game): RedirectResponse|JsonResponse
    {
        $game = $this->withPictures($request, fn (array $pictures) => $this->manager->update($game, [
            'details' => $request->details(), 'url' => $request->validated('external_url'), 'embed_title' => $request->validated('embed_title'),
            'pictures' => $pictures + ($request->boolean('remove_picture') ? ['picture_path' => null] : []),
        ], $request->user()));

        return $this->answer($request, $game, ['status' => 'The game was saved.']);
    }

    /** Covers and preview pictures, also of games that are not published. */
    public function image(Game $game, string $kind): Response
    {
        Gate::authorize('view', $game);

        return $this->images->response($game, $kind);
    }

    public function destroy(Request $request, Game $game): RedirectResponse
    {
        Gate::authorize('publish', $game);
        $this->manager->delete($game, $request->user());

        return redirect()->route('admin.games.all')->with('status', 'The game was deleted. It can be restored: choose the status “Deleted” in the list.');
    }

    private function form(?Game $game): View
    {
        return view('admin.games.form', [
            'game' => $game,
            'categories' => GameCategory::orderBy('name')->pluck('name', 'name')->all(),
            'difficulties' => array_combine(array_column(Difficulty::cases(), 'value'), array_map(fn (Difficulty $d) => $d->label(), Difficulty::cases())),
            'websites' => GameProvider::where('is_active', true)->orderBy('domain')->pluck('domain'),
            'builtin' => $game ? [] : Game::where('source', GameSource::Builtin)->orderBy('title')->pluck('title', 'code')->all(),
        ]);
    }

    /** Uploaded pictures are only kept when the game was really saved. */
    private function withPictures(GameRequest $request, Closure $save): Game
    {
        $stored = [];

        try {
            foreach ($request->pictures() as $kind => $file) {
                $stored[GameImages::KINDS[$kind]] = $this->images->store($file, $kind);
            }

            return $save($stored);
        } catch (Throwable $e) {
            array_map($this->images->delete(...), $stored);

            throw $e;
        }
    }

    /** The upload form asks with a script, to show the progress, and then opens the page itself. */
    private function answer(Request $request, Game $game, array $message): RedirectResponse|JsonResponse
    {
        $url = route('admin.games.show', $game);

        if ($request->expectsJson()) {
            $request->session()->flash(...[array_key_first($message), reset($message)]);

            return response()->json(['redirect' => $url]);
        }

        return redirect()->to($url)->with($message);
    }

    /** As in the activity log: every entry for a Super Admin, their own for everybody else. */
    private function activityOf(Request $request)
    {
        return AdminActivityLog::with('admin')->visibleTo($request->user())->whereIn('action', array_column(ActivityAction::games(), 'value'))->latest('id');
    }
}
