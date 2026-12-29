<?php

namespace App\Models;

use App\Enums\SocialProvider;

/** A Google, Facebook or Apple login that belongs to a player. */
class SocialAccount extends PlayerRecord
{
    public $timestamps = true;

    protected function casts(): array
    {
        return ['provider' => SocialProvider::class];
    }
}
