<?php

use App\Exceptions\ApiErrors;
use App\Http\Middleware\CheckApiRequest;
use App\Http\Middleware\EndOldLogins;
use App\Http\Middleware\EnsureAdminIsActive;
use App\Http\Middleware\EnsurePlayerIsActive;
use App\Http\Middleware\PrivatePages;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: [__DIR__.'/../routes/player.php', __DIR__.'/../routes/admin.php'],
        health: '/up',
        // these addresses have no session
        then: function () {
            Route::group([], __DIR__.'/../routes/apple.php');
            Route::group([], __DIR__.'/../routes/game-files.php');
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias(['active' => EnsureAdminIsActive::class, 'auth.session' => EndOldLogins::class, 'private' => PrivatePages::class]);
        // for every page and request of the player side, also for guests
        $middleware->group('player', [PrivatePages::class, EndOldLogins::class, EnsurePlayerIsActive::class]);
        $middleware->group('player.api', [CheckApiRequest::class, 'throttle:player-api']);

        // a disabled account is logged out before Laravel asks whether somebody is logged in
        $middleware->prependToPriorityList(before: AuthenticatesRequests::class, prepend: EnsurePlayerIsActive::class);

        // saved games and passwords are taken exactly as they are sent
        $api = fn (Request $request) => $request->is('api/*');
        $middleware->trimStrings(except: [$api]);
        $middleware->convertEmptyStringsToNull(except: [$api]);

        $admin = fn (Request $request) => $request->is('admin', 'admin/*');
        $middleware->redirectGuestsTo(fn (Request $request) => $admin($request) ? route('admin.login') : route('login'));
        $middleware->redirectUsersTo(fn (Request $request) => $admin($request) ? route('admin.dashboard') : route('profile'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(fn (Request $request) => $request->is('api/*') || $request->expectsJson());
        $exceptions->render(fn (Throwable $e, Request $request) => $request->is('api/*') ? ApiErrors::respond($e) : null);
    })->create();
