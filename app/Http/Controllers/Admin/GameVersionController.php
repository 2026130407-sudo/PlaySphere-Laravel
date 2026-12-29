<?php

namespace App\Http\Controllers\Admin;

use App\Enums\VersionStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\GameRequest;
use App\Models\Game;
use App\Models\GameVersion;
use App\Services\Games\GameVersions;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/** Uploaded ZIP files and versions of games. */
class GameVersionController extends Controller
{
    public function __construct(private GameVersions $versions) {}

    public function index(Request $request): View
    {
        $this->versions->finishInterrupted();
        $status = is_string($request->query('status')) ? VersionStatus::tryFrom($request->query('status')) : null;

        return view('admin.games.uploads', [
            'versions' => GameVersion::with(['parent', 'uploader'])->when($status, fn ($query) => $query->where('status', $status))->latest('id')->paginate(15)->appends(array_filter(['status' => $status?->value])),
            'status' => $status,
        ]);
    }

    public function store(Request $request, Game $game): RedirectResponse|JsonResponse
    {
        Gate::authorize('upload', $game);
        $request->validate(['package' => GameRequest::packageRules()], GameRequest::packageMessages());
        $version = $this->versions->upload($game, $request->file('package'), $request->user());
        $good = $version->status === VersionStatus::Ready;
        $live = $good && $game->fresh()->active_version_id !== $version->id;
        $message = match (true) {
            ! $good => 'Version '.$version->number.' was refused. The reasons are in the list of versions. Nothing else changed.',
            $live => 'Version '.$version->number.' was checked and stored. Players keep the old version until you activate the new one.',
            default => 'Version '.$version->number.' was checked and stored. Preview the game before you publish it.',
        };
        $url = route('admin.games.show', $game).'#versions';

        if ($request->expectsJson()) {
            $request->session()->flash($good ? 'status' : 'error', $message);

            return response()->json(['redirect' => $url]);
        }

        return redirect()->to($url)->with($good ? 'status' : 'error', $message);
    }

    public function activate(Request $request, Game $game, GameVersion $version): RedirectResponse
    {
        Gate::authorize('update', $game);
        $this->versions->activate($game, $version, $request->user());

        return redirect()->to(route('admin.games.show', $game).'#versions')->with('status', 'Version '.$version->number.' is the active version now.');
    }

    public function destroy(Request $request, Game $game, GameVersion $version): RedirectResponse
    {
        Gate::authorize('publish', $game);
        $this->versions->remove($game, $version, $request->user());

        return redirect()->to(route('admin.games.show', $game).'#versions')->with('status', 'The files of version '.$version->number.' were deleted.');
    }
}
