<?php

namespace App\Http\Controllers\Player;

use App\Http\Controllers\Controller;
use App\Services\Player\DailyRewards;
use App\Services\Player\GameRewards;
use App\Services\Player\GameSaves;
use App\Services\Player\GuestImport;
use App\Services\Player\Leaderboard;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Games, saved games, challenges, moods, badges, the leaderboard and guest progress. */
class PlayController extends Controller
{
    public function open(Request $request, GameRewards $games): JsonResponse
    {
        return $this->ok(['play' => $games->open($request->user(), $request->json('game'))]);
    }

    public function complete(Request $request, GameRewards $games): JsonResponse
    {
        return $this->ok($games->complete($request->user(), $request->json()->all()));
    }

    public function loadSaves(Request $request, GameSaves $saves): JsonResponse
    {
        return $this->ok(['saves' => $saves->load($request->user(), $request->query('game'))]);
    }

    public function storeSave(Request $request, GameSaves $saves): JsonResponse
    {
        return $this->ok(['rev' => $saves->store($request->user(), $request->json()->all())]);
    }

    public function claim(Request $request, DailyRewards $daily): JsonResponse
    {
        return $this->ok($daily->claim($request->user(), $request->json('id')));
    }

    public function mood(Request $request, DailyRewards $daily): JsonResponse
    {
        return $this->ok($daily->mood($request->user(), $request->json('mood')));
    }

    public function collect(Request $request, DailyRewards $daily): JsonResponse
    {
        return $this->ok($daily->collect($request->user(), $request->json('id')));
    }

    public function leaderboard(Request $request, Leaderboard $leaderboard): JsonResponse
    {
        return $this->ok($leaderboard->show($request->user(), $request->query('period')));
    }

    public function previewImport(Request $request, GuestImport $guest): JsonResponse
    {
        return $this->ok($guest->preview($request->user(), $request->json()->all()));
    }

    public function import(Request $request, GuestImport $guest): JsonResponse
    {
        return $this->ok($guest->import($request->user(), $request->json()->all()));
    }
}
