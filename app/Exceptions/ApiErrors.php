<?php

namespace App\Exceptions;

use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

/** Every error of the player API in one shape: {ok, error, message}. Internal details are never included. */
class ApiErrors
{
    /** MySQL cannot be reached or refuses the connection. */
    private const DOWN = [2002, 2006, 1044, 1045, 1049];

    public static function respond(Throwable $e): JsonResponse
    {
        [$status, $error, $message, $extra] = match (true) {
            $e instanceof ApiException => [$e->status, $e->error, $e->getMessage(), $e->extra],
            $e instanceof ValidationException => [422, 'invalid', 'Please check the marked fields.', ['fields' => array_map(fn (array $m) => $m[0], $e->errors())]],
            $e instanceof AuthenticationException => [401, 'login_required', 'Please log in to do this.', []],
            $e instanceof QueryException && in_array((int) ($e->errorInfo[1] ?? $e->getCode()), self::DOWN, true) => [503, 'unavailable', 'Accounts are not available right now. Please try again later.', []],
            $e instanceof HttpExceptionInterface => self::http($e->getStatusCode()),
            default => [500, 'server_error', 'Something went wrong on our side. Please try again.', []],
        };

        return response()->json(['ok' => false, 'error' => $error, 'message' => $message] + $extra, $status, $e instanceof HttpExceptionInterface ? $e->getHeaders() : []);
    }

    private static function http(int $status): array
    {
        return match ($status) {
            404 => [404, 'not_found', 'Unknown address.', []],
            405 => [405, 'method', 'This request was refused.', []],
            413 => [413, 'too_large', 'This request is too large.', []],
            419 => [403, 'stale_page', 'Your login changed. Please reload the page.', []],
            429 => [429, 'rate_limited', 'Too many requests. Please wait a moment and try again.', []],
            default => [$status, $status < 500 ? 'refused' : 'server_error', $status < 500 ? 'This request was refused.' : 'Something went wrong on our side. Please try again.', []],
        };
    }
}
