<?php

namespace App\Support;

use App\Exceptions\ApiException;
use Illuminate\Support\Facades\RateLimiter;

/** Stops too many attempts in a short time. */
final class Limits
{
    public static function check(string $name, int $max, int $seconds, string $message = 'Too many requests. Please wait a moment and try again.'): void
    {
        if (RateLimiter::hit($name, $seconds) > $max) {
            throw new ApiException('rate_limited', $message, 429);
        }
    }
}
