<?php

namespace App\Models;

/** The saved state of one game. Never proof of XP. */
class GameSave extends PlayerRecord
{
    protected $table = 'user_game_saves';
}
