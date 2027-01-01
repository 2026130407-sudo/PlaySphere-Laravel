<?php

namespace App\Providers;

use App\Enums\RoleName;
use App\Models\Admin;
use App\Models\Player;
use App\View\AdminLayout;
use App\View\PlayerLayout;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use RuntimeException;
use SocialiteProviders\Apple\Provider as AppleProvider;
use SocialiteProviders\Manager\SocialiteWasCalled;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->protectDatabases();

        // one gate per permission, so controllers and views ask the same question; a player never passes one
        foreach (array_keys(RoleName::PERMISSIONS) as $permission) {
            Gate::define($permission, fn (Admin|Player $user) => $user instanceof Admin && $user->role->name->can($permission));
        }

        // one password rule for administrators (bcrypt reads 72 characters); players: App\Rules\PlayerPassword
        Password::defaults(fn () => Password::min(8)->max(72)->letters()->numbers());

        RateLimiter::for('player-api', fn (Request $request) => array_filter([
            Limit::perMinute(1200)->by('ip:'.$request->ip()),
            $request->user('player') ? Limit::perMinute(300)->by('player:'.$request->user('player')->id) : null,
        ]));

        // the address comes from the settings, never from the request: somebody else could have sent that with a false host name
        ResetPassword::createUrlUsing(fn (Player $player, string $token) => rtrim(config('app.url'), '/').route('password.reset', ['token' => $token, 'email' => $player->email], false));

        // Google and Facebook are part of Socialite, Apple is a separate package
        Event::listen(fn (SocialiteWasCalled $event) => $event->extendSocialite('apple', AppleProvider::class));

        View::composer('player.layout', PlayerLayout::class);
        View::composer('admin.layouts.app', AdminLayout::class);
        Model::shouldBeStrict(! $this->app->isProduction());
        Paginator::useBootstrapFive();
    }

    /**
     * This application may only ever use its own databases, never the original "playsphere" one.
     * Commands that empty a database are always refused; the tests undo their own changes instead.
     */
    private function protectDatabases(): void
    {
        $name = (string) config('database.connections.'.config('database.default').'.database');

        // the automatic tests have their own temporary MySQL server, see tests/TemporaryMysql.php
        $allowed = $name === 'playsphere_laravel' || ($this->app->runningUnitTests() && preg_match('/^playsphere_tests(_[1-9])?$/D', $name));

        if (! $allowed) {
            throw new RuntimeException('Stopped for safety: this project may not use the configured database.');
        }

        DB::prohibitDestructiveCommands();
    }
}
