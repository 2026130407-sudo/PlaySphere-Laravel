<?php

namespace App\Http\Controllers\Player;

use App\Enums\GameSource;
use App\Http\Controllers\Controller;
use App\Models\Game;
use App\Services\Games\GameFrame;
use App\Services\Games\GameImages;
use App\Services\Player\Catalogue;
use Illuminate\Http\Request;
use Illuminate\Http\Response as Page;
use Symfony\Component\HttpFoundation\Response;

/** The Game Library page, and the addresses in routes/game-files.php. */
class GameController extends Controller
{
    /** The frame of the library may only show PlaySphere itself and the websites of published external games. */
    public function library(Catalogue $catalogue): Page
    {
        return response()->view('player.games')->header('Content-Security-Policy', implode(' ', ["frame-src 'self'", ...$catalogue->websites()]));
    }

    /** Where the frame of a game starts. */
    public function play(string $game, GameFrame $frame): Response
    {
        $url = null;

        if ($found = $this->published($game)) {
            $url = match ($found->source) {
                GameSource::Builtin => asset("arcade/$found->code.html"),
                GameSource::Upload => $frame->playUrl($found),
                GameSource::External => $found->external_url,
            };
        }

        $response = $url ? redirect()->away($url) : response()->view('player.game-unavailable', status: 404);
        $response->headers->add(['Cache-Control' => 'no-store, private', 'X-Frame-Options' => 'SAMEORIGIN', 'Referrer-Policy' => 'no-referrer']);

        return $response;
    }

    public function files(Request $request, string $pass, string $path, GameFrame $frame): Response
    {
        return $frame->respond($request, $pass, $path);
    }

    /** The address changes with the picture, so browsers may keep it. */
    public function image(string $game, string $kind, GameImages $images): Response
    {
        $found = $this->published($game);
        abort_unless($found, 404);
        $response = $images->response($found, $kind);
        $response->headers->set('Cache-Control', 'public, max-age=86400');

        return $response;
    }

    private function published(string $code): ?Game
    {
        return app(Catalogue::class)->available($code) ? Game::with('activeVersion')->find($code) : null;
    }
}
