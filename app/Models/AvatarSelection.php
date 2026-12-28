<?php

namespace App\Models;

/** A character with its glow and backdrop. One per player is the current one. */
class AvatarSelection extends PlayerRecord
{
    protected $table = 'avatar_selections';

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'updated_at' => 'datetime'];
    }
}
