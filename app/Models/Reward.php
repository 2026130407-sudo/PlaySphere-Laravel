<?php

namespace App\Models;

/** One entry in the history of XP and points. "ref" can exist only once per player. */
class Reward extends PlayerRecord
{
    protected $table = 'reward_transactions';

    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }
}
