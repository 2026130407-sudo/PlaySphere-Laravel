<?php

namespace App\Exceptions;

use RuntimeException;

/** An error of the player API that is safe to show. Everything else becomes a general message, see ApiErrors. */
class ApiException extends RuntimeException
{
    public function __construct(public readonly string $error, string $message, public readonly int $status = 422, public readonly array $extra = [])
    {
        parent::__construct($message);
    }

    /** An expected situation, not a fault for the error log. */
    public function report(): bool
    {
        return true;
    }
}
