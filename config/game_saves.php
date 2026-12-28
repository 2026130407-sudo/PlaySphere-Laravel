<?php

/*
| Browser storage keys that belong to each game. Only these keys are accepted in a saved game.
| "_shared" holds the counters that several games use together.
*/
return [
    'max_bytes' => 262144,

    'keys' => [
        '2048' => ['bestScore_2048_hub', 'gameState_2048_hub', 'playerStats_2048_hub'],
        'ball-pool' => ['arcade_hub_pool_elo_v1'],
        'bingo' => ['bingo_hub_muted_v1', 'bingo_hub_wins_v1', 'bingo_hub_games_v1', 'bingo_hub_streak_v1', 'bingo_hub_name_v1'],
        'block-blast' => ['playsphere_blockblast_best_record', 'playsphere_blockblast_games_played'],
        'bull-rush' => ['bull_rush_portal_v2'],
        'candy-crush' => ['playsphere_candy_crush_state_v1'],
        'clatter-street' => ['clatter-street-1'],
        'clumsy-bird' => ['clumsy_bird_portal_v1', 'playsphere_stats_v1_clumsy_bird'],
        'connect-four' => ['playsphere_stats_v1_connect_four'],
        'cyber-recon' => ['cyber_recon_save_v1', 'bestScore_cyberrecon_hub', 'lastScore_cyberrecon_hub'],
        'feather-rally' => ['feather-rally-1', 'portal_feather_rally_awarded_levels'],
        'lantern-fist' => ['lantern-fist-1'],
        'last-delivery' => ['bestScore_runrun_hub', 'lastScore_runrun_hub'],
        'liquid-sort' => ['liquidSortBestLevel'],
        'match-it-up' => ['match-it-up-hub-1'],
        'pac-man' => ['pacmanHighScore'],
        'ping-pong' => ['arcade_hub_pong3d_v1', 'playsphere_stats_v1_ping_pong'],
        'snake' => ['snake_rush_portal_v1', 'playsphere_best_record_v1_snake_rush'],
        'snaker-io' => ['snaker_io_muted_v1', 'snaker_io_best_length_v1', 'snaker_io_best_kills_v1', 'snaker_io_nickname_v1', 'playsphere_best_record_v1_snaker_io'],
        'star-circuit' => ['star-circuit'],
        'sudoku' => ['sudokuStars', 'bestScore_sudoku_hub', 'lastScore_sudoku_hub'],
        'tic-tac-toe' => ['arcade_hub_ttt_best_wins_v1'],
        'till-town' => ['till-town-1', 'till-town-hub-1'],
        'world-flags-quiz' => ['world_flags_quiz_clumsy_v1'],
        '_shared' => ['portal_total_points_hub', 'portal_today_points_hub', 'portal_clatter_street_awarded_shifts', 'playsphere_total_points_v1', 'playsphere_today_date_v1', 'playsphere_today_points_v1', 'playsphere_universal_stats_v1', 'playsphere_player_id', 'playsphere_player_ref', 'playsphere_platform_total_points', 'playsphere_platform_today_date', 'playsphere_platform_today_points', 'playsphere_platform_total_points_v1', 'playsphere_platform_today_points_v1', 'playsphere_sound_enabled', 'arcade_hub_today_date_v1', 'arcade_hub_today_points_v1', 'arcade_hub_total_points_v1'],
    ],
];
