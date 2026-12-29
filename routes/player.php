<?php

use App\Http\Controllers\Player\AccountController;
use App\Http\Controllers\Player\ArticleController;
use App\Http\Controllers\Player\CommunityController;
use App\Http\Controllers\Player\GameController;
use App\Http\Controllers\Player\PageController;
use App\Http\Controllers\Player\PasswordResetController;
use App\Http\Controllers\Player\PlayController;
use App\Http\Controllers\Player\SocialController;
use Illuminate\Support\Facades\Route;

/** The player side: the pages, and the API their scripts use. */
Route::middleware('player')->group(function () {
    Route::view('/', 'player.home')->name('home');
    Route::view('about', 'player.about')->name('about');
    Route::get('games', [GameController::class, 'library'])->name('games');
    Route::view('learn', 'player.learn')->name('learn');
    Route::get('profile', [PageController::class, 'profile'])->name('profile'); // guests see what an account is for
    Route::redirect('dashboard', 'profile');
    Route::get('community', [PageController::class, 'community'])->name('community');
    Route::get('articles', [ArticleController::class, 'index'])->name('articles.index');
    Route::get('articles/{slug}', [ArticleController::class, 'show'])->name('articles.show');
    Route::get('articles/{slug}/image', [ArticleController::class, 'image'])->name('articles.image');
    Route::get('{page}.html', [PageController::class, 'old'])->whereIn('page', ['index', 'about', 'games', 'learn', 'profile', 'community', 'article', 'login', 'register']);

    Route::view('login', 'player.login')->name('login');
    Route::view('register', 'player.register')->name('register');
    Route::get('forgot-password', [PasswordResetController::class, 'request'])->name('password.request');
    Route::get('reset-password/{token}', [PasswordResetController::class, 'form'])->name('password.reset');
    Route::middleware('throttle:6,1')->group(function () {
        Route::post('forgot-password', [PasswordResetController::class, 'email'])->name('password.email');
        Route::post('reset-password', [PasswordResetController::class, 'reset'])->name('password.store');
    });

    // Google, Facebook and Apple; the answer of Apple arrives in routes/apple.php
    Route::middleware('throttle:20,1,social')->prefix('auth')->name('social.')->group(function () {
        Route::get('finish', [SocialController::class, 'finish'])->name('finish')->withoutMiddleware('throttle:20,1,social');
        Route::post('finish', [SocialController::class, 'register'])->name('register');
        Route::post('finish/login', [SocialController::class, 'link'])->name('link');
        Route::post('finish/cancel', [SocialController::class, 'cancel'])->name('cancel');
        Route::get('{provider}', [SocialController::class, 'start'])->name('start');
        Route::get('{provider}/callback', [SocialController::class, 'callback'])->name('callback');
        Route::middleware('auth:player')->group(function () {
            Route::post('{provider}/connect', [SocialController::class, 'connect'])->name('connect');
            Route::post('{provider}/disconnect', [SocialController::class, 'disconnect'])->name('disconnect');
        });
    });

    Route::prefix('api')->middleware('player.api')->group(function () {
        Route::post('auth/register', [AccountController::class, 'register']);
        Route::post('auth/login', [AccountController::class, 'login']);
        Route::get('community/list', [CommunityController::class, 'index']);
        Route::get('leaderboard', [PlayController::class, 'leaderboard']);

        Route::middleware('auth:player')->group(function () {
            Route::post('auth/logout', [AccountController::class, 'logout']);
            Route::post('auth/password', [AccountController::class, 'password']);
            Route::get('state', [AccountController::class, 'state']);
            Route::post('profile/save', [AccountController::class, 'profile']);
            Route::post('prefs/save', [AccountController::class, 'preferences']);
            Route::post('avatar/save', [AccountController::class, 'avatar']);
            Route::post('progress/clear', [AccountController::class, 'clear']);
            Route::post('progress/reset', [AccountController::class, 'reset']);

            Route::post('game/open', [PlayController::class, 'open']);
            Route::post('game/complete', [PlayController::class, 'complete']);
            Route::get('saves/load', [PlayController::class, 'loadSaves']);
            Route::post('saves/store', [PlayController::class, 'storeSave']);
            Route::post('quest/claim', [PlayController::class, 'claim']);
            Route::post('mood/log', [PlayController::class, 'mood']);
            Route::post('vault/collect', [PlayController::class, 'collect']);
            Route::post('import/preview', [PlayController::class, 'previewImport']);
            Route::post('import/run', [PlayController::class, 'import']);

            Route::post('community/post', [CommunityController::class, 'post']);
            Route::post('community/editPost', [CommunityController::class, 'edit']);
            Route::post('community/comment', [CommunityController::class, 'comment']);
            Route::post('community/like', [CommunityController::class, 'like']);
            Route::post('community/deletePost', [CommunityController::class, 'deletePost']);
            Route::post('community/deleteComment', [CommunityController::class, 'deleteComment']);
        });
    });
});
