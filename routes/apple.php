<?php

use App\Http\Controllers\Player\SocialController;
use Illuminate\Support\Facades\Route;

/**
 * Apple sends its answer as a form from its own website, without the login cookie. This one address has no session, so it can
 * neither log anybody in nor replace a login. It only passes the answer on, see SocialController::relay().
 */
Route::post('auth/apple/callback', [SocialController::class, 'relay'])->middleware('throttle:30,1,social-apple')->name('social.apple');
