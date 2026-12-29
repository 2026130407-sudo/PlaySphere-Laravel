<?php

namespace App\Exceptions;

use App\Models\Game;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use RuntimeException;

/** A step that is not possible now, for example publishing a game without files. Nothing is saved and the game page says why. */
class GameStepException extends RuntimeException
{
    public function __construct(private Game $game, string $message)
    {
        parent::__construct($message);
    }

    public function render(Request $request): RedirectResponse|JsonResponse
    {
        return $request->expectsJson()
            ? response()->json(['message' => $this->getMessage()], 409)
            : redirect()->route('admin.games.show', $this->game)->with('error', $this->getMessage());
    }

    /** An expected situation, not a fault for the error log. */
    public function report(): bool
    {
        return true;
    }
}
