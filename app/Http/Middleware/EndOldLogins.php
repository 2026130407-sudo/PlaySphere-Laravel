<?php

namespace App\Http\Middleware;

use App\Support\Login;
use Closure;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Session\Middleware\AuthenticateSession;

/**
 * Logs out other devices after a password change. Laravel's own version empties the whole session; here the player and the
 * admin side share it, so only the side whose password changed is logged out.
 */
class EndOldLogins extends AuthenticateSession
{
    /** Laravel compares the old and the new password. Whoever logged in before there was one has nothing to compare. */
    public function handle($request, Closure $next)
    {
        if ($this->auth->getDefaultDriver() === 'player' && $request->session()->get(Login::NO_PASSWORD) && $request->user()?->getAuthPassword()) {
            $this->logout($request);
        }

        return parent::handle($request, $next);
    }

    protected function logout($request)
    {
        $guard = $this->auth->getDefaultDriver();
        $this->guard()->logoutCurrentDevice();
        Login::forget($guard);

        throw new AuthenticationException('Unauthenticated.', [$guard], $this->redirectTo($request));
    }
}
