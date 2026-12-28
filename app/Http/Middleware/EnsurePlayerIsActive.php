<?php

namespace App\Http\Middleware;

use App\Support\Login;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** A player whose account was disabled is a guest from the next request on. */
class EnsurePlayerIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::guard('player')->user()?->is_active === false) {
            Login::end('player');
        }

        return $next($request);
    }
}
