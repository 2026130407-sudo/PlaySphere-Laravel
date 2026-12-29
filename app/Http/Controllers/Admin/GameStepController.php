<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ActivityAction;
use App\Enums\GameSource;
use App\Enums\VersionStatus;
use App\Http\Controllers\Controller;
use App\Models\Game;
use App\Models\GameVersion;
use App\Services\ActivityLogger;
use App\Services\Games\GameFrame;
use App\Services\Games\GameManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

/** Preview, publishing and rewards. What is possible in which status is decided by App\Services\Games\GameManager. */
class GameStepController extends Controller
{
    public function __construct(private GameManager $manager) {}

    /** Shows the real game in a closed frame. Nothing is recorded for players and the status does not change. */
    public function preview(Request $request, Game $game, GameFrame $frame, ActivityLogger $activity): Response
    {
        Gate::authorize('preview', $game);
        $version = null;

        if ($game->source === GameSource::Upload) {
            $wanted = $request->query('version');
            $version = is_string($wanted) && ctype_digit($wanted) ? $game->versions()->where('number', $wanted)->first() : $game->activeVersion;
            abort_unless($version instanceof GameVersion && $version->status === VersionStatus::Ready, 404);
        }

        $activity->log($request->user(), ActivityAction::GamePreview, $game, 'Previewed the game "'.$game->title.'"'.($version ? ' (version '.$version->number.')' : ''));
        $website = $game->source === GameSource::External ? ' https://'.parse_url($game->external_url, PHP_URL_HOST) : '';

        return response()->view('admin.games.preview', [
            'game' => $game, 'version' => $version, 'url' => $frame->previewUrl($game, $version),
            'sandbox' => $website ? GameFrame::SANDBOX_EXTERNAL : GameFrame::SANDBOX,
        ])->header('Content-Security-Policy', "frame-src 'self'$website");
    }

    public function publish(Request $request, Game $game): RedirectResponse
    {
        Gate::authorize('publish', $game);
        $this->manager->publish($game, $request->user(), $request->boolean('seen'));

        return $this->done($game, 'The game is published. Players see it in the Game Library now.');
    }

    public function unpublish(Request $request, Game $game): RedirectResponse
    {
        Gate::authorize('publish', $game);
        $this->manager->unpublish($game, $request->user());

        return $this->done($game, 'The game is not in the Game Library any more. The records of players were kept.');
    }

    public function draft(Request $request, Game $game): RedirectResponse
    {
        Gate::authorize('update', $game);
        $this->manager->draft($game, $request->user());

        return $this->done($game, 'The game was saved as a draft. Players do not see it.');
    }

    public function archive(Request $request, Game $game): RedirectResponse
    {
        Gate::authorize('publish', $game);
        $this->manager->archive($game, $request->user());

        return $this->done($game, 'The game was archived. The records of players were kept.');
    }

    public function restore(Request $request, Game $game): RedirectResponse
    {
        Gate::authorize('publish', $game);
        $this->manager->restore($game, $request->user());

        return $this->done($game, 'The game was restored. Publish it when players should see it again.');
    }

    public function rewards(Request $request, Game $game): RedirectResponse
    {
        Gate::authorize('publish', $game);
        abort_if($game->trashed(), 404);
        $in = $request->validate([
            'earns' => ['nullable', 'boolean'],
            'xp' => ['required', 'integer', 'min:1', 'max:'.config('games.max_reward_xp')],
            'points' => ['required', 'integer', 'min:0', 'max:'.config('games.max_reward_points')],
        ], attributes: ['xp' => 'XP']);
        $this->manager->rewards($game, $request->boolean('earns'), (int) $in['xp'], (int) $in['points'], $request->user());

        return $this->done($game, 'The rewards of this game were saved. Rewards that players already have do not change.');
    }

    private function done(Game $game, string $message): RedirectResponse
    {
        return redirect()->route('admin.games.show', $game)->with('status', $message);
    }
}
