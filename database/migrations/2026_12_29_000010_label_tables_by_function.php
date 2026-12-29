<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Groups the tables by function, A to K, in place of the six modules. phpMyAdmin and HeidiSQL can sort by this comment.
 * Only the label changes: no name, column, key or row. INPLACE and LOCK=NONE make MySQL refuse instead of copying a table.
 */
return new class extends Migration
{
    private const GROUPS = [
        'A ACCOUNTS' => [
            'users' => 'player accounts',
            'user_profiles' => 'profile and settings',
            'social_accounts' => 'Google, Facebook, Apple logins',
            'password_reset_tokens' => 'links for a new password',
            'sessions' => 'open visits (Laravel)',
            'guest_imports' => 'guest progress taken over',
        ],
        'B ADMIN' => [
            'admins' => 'administrator accounts',
            'admin_roles' => 'roles of administrators',
            'admin_activity_logs' => 'what administrators did',
            'admin_notifications' => 'messages to administrators',
        ],
        'C GAMES' => [
            'games' => 'Game Library',
            'game_categories' => 'categories of games',
            'game_versions' => 'uploaded ZIP files',
            'game_providers' => 'approved websites',
        ],
        'D GAME ACTIVITY' => [
            'game_plays' => 'opened games',
            'game_completions' => 'completed games',
            'user_game_saves' => 'saved games of players',
            'activity_log' => 'history of a player',
        ],
        'E REWARDS' => [
            'user_progress' => 'XP, points and level',
            'reward_transactions' => 'ledger of XP and points',
            'vault_items' => 'badges in the Rewards Vault',
        ],
        'F AVATARS' => [
            'avatars' => 'list of characters',
            'avatar_selections' => 'chosen characters',
        ],
        'G COMMUNITY' => [
            'community_posts' => 'posts of players',
            'community_comments' => 'comments on posts',
            'community_likes' => 'likes on posts',
        ],
        'H CHALLENGES' => [
            'challenges' => 'list of daily challenges',
            'activity_days' => 'actions that count once a day',
            'mood_entries' => 'mood check-ins',
        ],
        'I ACHIEVEMENTS' => [
            'achievements' => 'list of achievements',
            'user_achievements' => 'unlocked achievements',
        ],
        'J ARTICLES' => [
            'articles' => 'wellness articles',
            'article_categories' => 'categories of articles',
            'article_sources' => 'sources of articles',
            'article_submission_histories' => 'steps of the approval',
        ],
        'K SYSTEM' => [
            'migrations' => 'database steps (Laravel)',
        ],
    ];

    public function up(): void
    {
        foreach (self::GROUPS as $group => $tables) {
            foreach ($tables as $table => $purpose) {
                DB::statement('ALTER TABLE `'.DB::getTablePrefix().$table.'` COMMENT = '.DB::getPdo()->quote("$group: $purpose").', ALGORITHM=INPLACE, LOCK=NONE');
            }
        }
    }

    /** Back to the six modules. */
    public function down(): void
    {
        (require __DIR__.'/2026_12_29_000008_label_tables_by_module.php')->up();
    }
};
