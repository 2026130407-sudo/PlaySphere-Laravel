<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Writes the module and purpose of every table into its comment, so phpMyAdmin and HeidiSQL can sort the tables by module.
 * Only this label changes: no name, column, key or row. INPLACE and LOCK=NONE make MySQL refuse instead of copying a table.
 */
return new class extends Migration
{
    private const MODULES = [
        '1 ADMIN' => [
            'admins' => 'administrator accounts',
            'admin_roles' => 'roles of administrators',
            'admin_activity_logs' => 'what administrators did',
            'admin_notifications' => 'messages to administrators',
        ],
        '2 COMMUNITY' => [
            'community_posts' => 'posts of players',
            'community_comments' => 'comments on posts',
            'community_likes' => 'likes on posts',
        ],
        '3 ACTIVITY' => [
            'activity_days' => 'actions that count once a day',
            'activity_log' => 'history of a player',
            'mood_entries' => 'mood check-ins',
            'achievements' => 'list of achievements',
            'user_achievements' => 'unlocked achievements',
            'user_progress' => 'XP, points and level',
            'reward_transactions' => 'ledger of XP and points',
        ],
        '4 ARTICLE' => [
            'articles' => 'wellness articles',
            'article_categories' => 'categories of articles',
            'article_sources' => 'sources of articles',
            'article_submission_histories' => 'steps of the approval',
        ],
        '5 GAMES' => [
            'games' => 'Game Library',
            'game_categories' => 'categories of games',
            'game_providers' => 'approved websites',
            'game_versions' => 'uploaded ZIP files',
            'game_plays' => 'opened games',
            'game_completions' => 'completed games',
            'user_game_saves' => 'saved games of players',
            'challenges' => 'list of daily challenges',
            'avatars' => 'list of characters',
            'avatar_selections' => 'chosen characters',
            'vault_items' => 'badges in the Rewards Vault',
        ],
        '6 CORE' => [
            'users' => 'player accounts',
            'user_profiles' => 'profile and settings',
            'social_accounts' => 'Google, Facebook, Apple logins',
            'guest_imports' => 'guest progress taken over',
            'password_reset_tokens' => 'links for a new password',
            'sessions' => 'open visits (Laravel)',
            'migrations' => 'database steps (Laravel)',
        ],
    ];

    public function up(): void
    {
        foreach (self::MODULES as $module => $tables) {
            foreach ($tables as $table => $purpose) {
                $this->comment($table, "$module: $purpose");
            }
        }
    }

    public function down(): void
    {
        foreach (array_merge(...array_values(self::MODULES)) as $table => $purpose) {
            $this->comment($table, '');
        }
    }

    private function comment(string $table, string $text): void
    {
        DB::statement('ALTER TABLE `'.DB::getTablePrefix().$table.'` COMMENT = '.DB::getPdo()->quote($text).', ALGORITHM=INPLACE, LOCK=NONE');
    }
};
