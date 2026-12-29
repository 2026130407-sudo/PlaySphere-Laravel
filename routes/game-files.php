<?php

use App\Http\Controllers\Player\GameController;
use Illuminate\Support\Facades\Route;

/**
 * Opening games and their files. These addresses have no session: they never read or renew a login, so an uploaded game that
 * asks for one of them gets nothing personal. Only published games answer here, except with the pass of a preview.
 */
Route::controller(GameController::class)->name('games.')->group(function () {
    Route::get('games/{game}/play', 'play')->where('game', '[a-z0-9-]{1,40}')->name('play');
    Route::get('games/{game}/{kind}', 'image')->where('game', '[a-z0-9-]{1,40}')->whereIn('kind', ['cover', 'picture'])->name('image');
    Route::get('game-files/{pass}/{path}', 'files')->where(['pass' => '[a-z0-9.-]{20,160}', 'path' => '.+'])->name('files');
});
