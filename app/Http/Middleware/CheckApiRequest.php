<?php

namespace App\Http\Middleware;

use App\Exceptions\ApiException;
use App\Support\Login;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Laravel already refuses requests from other websites (PreventRequestForgery). This also compares the token of the open page
 * with the login, so a tab from before a login or logout cannot write into the account that is open now.
 */
class CheckApiRequest
{
    private const MAX_BYTES = 4194304;

    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->isMethodSafe()) {
            if (! $request->isJson() || $request->header('X-Requested-With') !== 'PlaySphere') {
                throw new ApiException('forbidden', 'This request was refused.', 403);
            }

            if (strlen($request->getContent()) > self::MAX_BYTES) {
                throw new ApiException('too_large', 'This request is too large.', 413);
            }

            if (! hash_equals((string) $request->session()->get(Login::PAGE, ''), (string) $request->header('X-PlaySphere-Page'))) {
                throw new ApiException('stale_page', 'Your login changed. Please reload the page.', 403);
            }
        }

        return $next($request);
    }
}
