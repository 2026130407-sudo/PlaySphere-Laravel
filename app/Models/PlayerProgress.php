<?php

namespace App\Models;

/** XP, points and level. Only App\Services\Player\Progress changes this. */
class PlayerProgress extends PlayerRecord
{
    protected $table = 'user_progress';

    protected $primaryKey = 'user_id';

    public $incrementing = false;
}
