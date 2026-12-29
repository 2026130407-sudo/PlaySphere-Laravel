<?php

namespace App\View;

use App\Services\Player\Catalogue;
use App\Services\Player\PlayerState;
use App\Support\Login;
use Illuminate\View\View;

/** Tells the scripts of every player page who is logged in and gives them that player's data. A guest gets no data. */
class PlayerLayout
{
    public function __construct(private PlayerState $state, private Catalogue $catalogue) {}

    public function compose(View $view): void
    {
        $player = auth('player')->user();

        $view->with('boot', [
            'ok' => true,
            'now' => now()->getTimestampMs(),
            'user' => $player ? ['name' => $player->username, 'key' => $player->public_id, 'email' => $player->email] : null,
            'state' => $player ? $this->state->for($player) : null,
            'page' => session(Login::PAGE, ''),
            'csrf' => csrf_token(),
            // the games that players can open now, and the names of others in this player's history
            'games' => $this->catalogue->library(),
            'formerGames' => (object) ($player ? $this->catalogue->formerTitles($player->id) : []),
            'saveKeys' => config('game_saves.keys'),
            // once, after a login with Google, Facebook or Apple
            'entered' => (bool) session('entered'),
            'notice' => session('notice'),
        ]);
    }
}
