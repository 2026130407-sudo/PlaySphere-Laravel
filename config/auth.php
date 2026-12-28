<?php

use App\Models\Admin;
use App\Models\Player;

/*
| Players and administrators are two kinds of people with two tables and two guards.
| A player login never opens the admin area, and an admin login is not a player.
*/
return [
    'defaults' => ['guard' => 'player', 'passwords' => 'players'],

    'guards' => [
        'player' => ['driver' => 'session', 'provider' => 'players'],
        'admin' => ['driver' => 'session', 'provider' => 'admins'],
    ],

    'providers' => [
        'players' => ['driver' => 'eloquent', 'model' => Player::class],
        'admins' => ['driver' => 'eloquent', 'model' => Admin::class],
    ],

    // only players reset a password by e-mail; an administrator asks a Super Admin
    'passwords' => [
        'players' => ['provider' => 'players', 'table' => 'password_reset_tokens', 'expire' => 60, 'throttle' => 60],
    ],

    'password_timeout' => env('AUTH_PASSWORD_TIMEOUT', 10800),
];
