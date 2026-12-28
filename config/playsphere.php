<?php

/*
| The PlaySphere rules. The pages show the same numbers (public/js/main.js);
| tests/Feature/Player/CatalogueTest.php compares both sides.
*/
return [
    // only for local demonstrations, see database/seeders/SampleAdminSeeder.php
    'sample_admin_password' => env('SAMPLE_ADMIN_PASSWORD'),

    // minutes without activity before an administrator has to log in again
    'admin_idle_minutes' => (int) env('ADMIN_IDLE_MINUTES', 60),

    // every daily boundary uses this time zone; the database stores UTC
    'timezone' => 'Asia/Kuala_Lumpur',

    'level_xp' => 1000,

    'game' => [
        'xp' => 150,
        'points' => 75,
        'daily_cap' => 6,        // rewarded games per day; each game is rewarded once a day
        'min_seconds' => 8,      // a faster result is not believable
        'gap_seconds' => 60,     // between two results of the same game
        'max_seconds' => 86400,  // a game opened longer ago has to be restarted
        'reopen_seconds' => 120, // reopening the same game earlier is not counted as another start
    ],

    'mood_xp' => 50,
    'post_xp' => 30,
    'moods' => ['Happy' => 95, 'Relaxed' => 88, 'Neutral' => 65, 'Tired' => 55, 'Stressed' => 40],

    // guest records from before this day cannot be real
    'import_first_day' => '2026-01-01',

    'avatar' => [
        'default' => 'brakk',
        'alias' => ['aurelia' => 'armor-f4'], // a saved hero whose artwork was replaced
        'auras' => ['radiant' => 'Radiant', 'shadow' => 'Shadow', 'nature' => 'Nature', 'arcane' => 'Arcane', 'flame' => 'Flame', 'crystal' => 'Crystal', 'celestial' => 'Celestial', 'lightning' => 'Lightning', 'frost' => 'Frost', 'royal' => 'Royal'],
        'realms' => ['radiant', 'nature', 'shadow', 'arcane', 'warrior', 'grove', 'none'],
    ],

    // names of the labelled demo profiles (public/js/demo.js) and names that sound official
    'reserved_names' => ['celestemoon', 'kairozen', 'soraserenity', 'novalotus', 'milocloud', 'elenadream', 'bambubyte', 'lunavale', 'tidalrook', 'mossypixel', 'emberwilds', 'starlitfern', 'quietcomet', 'petaldash', 'duskotter',
        'voyager', 'anonymous', 'guest', 'admin', 'administrator', 'moderator', 'playsphere', 'support', 'system', 'root', 'null', 'undefined'],

    'weak_passwords' => ['password1', 'password123', '12345678a', 'qwerty123', 'abc12345', 'abcd1234', 'iloveyou1', 'welcome1', 'letmein1', 'playsphere1', 'playsphere123', 'passw0rd', 'p@ssw0rd', 'admin123', '1q2w3e4r'],
];
