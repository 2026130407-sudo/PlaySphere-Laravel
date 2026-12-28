<?php

namespace App\Models;

/** What a player tells about themselves, and their settings. */
class PlayerProfile extends PlayerRecord
{
    protected $table = 'user_profiles';

    protected $primaryKey = 'user_id';

    public $incrementing = false;

    protected function casts(): array
    {
        return ['show_leaderboard' => 'boolean', 'show_community' => 'boolean', 'preferences' => 'array'];
    }
}
