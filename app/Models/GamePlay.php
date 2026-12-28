<?php

namespace App\Models;

/** A game that was opened. Its token is needed to report a result. */
class GamePlay extends PlayerRecord
{
    protected $table = 'game_plays';

    protected function casts(): array
    {
        return ['counted' => 'boolean', 'started_at' => 'datetime'];
    }
}
