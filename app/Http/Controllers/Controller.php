<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;

abstract class Controller
{
    /** A successful answer of the player API; errors come from App\Exceptions\ApiErrors. */
    protected function ok(array $data = []): JsonResponse
    {
        return response()->json(['ok' => true] + $data, options: JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    }
}
