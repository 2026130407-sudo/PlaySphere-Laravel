<?php

namespace App\Http\Middleware;

use App\Support\Login;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** Ends the login of an administrator who was blocked, or who was away too long without "Keep me logged in". */
class EnsureAdminIsActive
{
    private const SEEN = 'admin_seen_at';

    public function handle(Request $request, Closure $next): Response
    {
        $guard = Auth::guard('admin');
        $seen = $request->session()->get(self::SEEN);

        if ($guard->viaRemember()) {
            $request->session()->put(Login::REMEMBERED, true);
        }

        $away = $seen && $seen < now()->subMinutes(config('playsphere.admin_idle_minutes'))->getTimestamp()
            && ! $request->session()->get(Login::REMEMBERED);

        if ($away || ! $guard->user()->is_active) {
            Login::end('admin');

            return redirect()->route('admin.login')->withErrors(['email' => 'Your session has ended. Please log in again.']);
        }

        $request->session()->put(self::SEEN, now()->getTimestamp());

        return $next($request);
    }
}
