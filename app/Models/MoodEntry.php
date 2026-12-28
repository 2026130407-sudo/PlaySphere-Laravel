<?php

namespace App\Models;

/** A mood check-in. */
class MoodEntry extends PlayerRecord
{
    protected $table = 'mood_entries';

    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }
}
