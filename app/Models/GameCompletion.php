<?php

namespace App\Models;

/** A finished goal in a game, with or without a reward. */
class GameCompletion extends PlayerRecord
{
    protected $table = 'game_completions';

    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }
}
