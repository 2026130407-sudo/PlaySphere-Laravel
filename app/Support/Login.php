<?php

namespace App\Support;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

/**
 * Starts and ends the login of one side. The player and the admin side share a browser session, so logging out of one side
 * must not touch the other. The session number changes every time.
 */
final class Login
{
    /** Session key of the token that the open pages of a player carry, see CheckApiRequest. */
    public const PAGE = 'player_page';

    /** Session key: this administrator chose "Keep me logged in", see EnsureAdminIsActive. */
    public const REMEMBERED = 'admin_remembered';

    /** Session key: at this login the player had no password, see EndOldLogins. */
    public const NO_PASSWORD = 'player_no_password';

    /** Hash of a random text nobody knows: an unknown account takes as long as a wrong password. */
    public const NOBODY = '$2y$12$khBn/lDjl5tqEOIqakDmF.MAgnJNl1gU7z33hv1IEZyrxAyCYK7ou';

    public static function start(string $guard, Authenticatable $user, bool $remember = false): void
    {
        session()->forget("password_hash_$guard");
        Auth::guard($guard)->login($user, $remember);
        self::renew($guard);
    }

    public static function renew(string $guard): void
    {
        session()->regenerate(true);

        if ($guard === 'player') {
            session()->put([self::PAGE => Str::random(40), self::NO_PASSWORD => Auth::guard($guard)->user()?->getAuthPassword() === null]);
        }
    }

    public static function end(string $guard): void
    {
        Auth::guard($guard)->logout();
        self::forget($guard);
    }

    /** Removes what the session knows about one side. */
    public static function forget(string $guard): void
    {
        session()->forget(["password_hash_$guard", ...($guard === 'player' ? [self::PAGE, self::NO_PASSWORD] : ['admin_seen_at', self::REMEMBERED])]);
        session()->regenerate(true);
    }
}
