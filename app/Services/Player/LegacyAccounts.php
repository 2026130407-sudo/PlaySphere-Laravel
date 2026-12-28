<?php

namespace App\Services\Player;

use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Copies the player accounts of the website before Laravel from a backup file of its database: accounts with their
 * passwords (they stay encrypted), profiles, progress, heroes, saved games and community texts.
 * The old database itself is never opened. Everything is saved together or not at all.
 */
class LegacyAccounts
{
    /** Tables with the columns that have the same name on both sides, parents first. */
    private const TABLES = [
        'users' => ['id', 'public_id', 'username', 'email', 'created_at', 'last_login_at'],
        'user_profiles' => ['user_id', 'bio', 'full_name', 'birth_date', 'gender', 'show_leaderboard', 'show_community', 'preferences', 'updated_at'],
        'user_progress' => ['user_id', 'xp', 'points', 'ranked_xp', 'updated_at'],
        'avatar_selections' => ['user_id', 'hero', 'aura', 'realm', 'is_active', 'updated_at'],
        'game_plays' => ['id', 'token', 'user_id', 'game', 'counted', 'day', 'started_at'],
        'game_completions' => ['id', 'user_id', 'play_id', 'event_no', 'game', 'score', 'seconds', 'result', 'source', 'day', 'created_at'],
        'reward_transactions' => ['id', 'user_id', 'ref', 'kind', 'label', 'xp', 'points', 'source', 'day', 'created_at'],
        'user_achievements' => ['user_id', 'achievement', 'source', 'unlocked_at'],
        'mood_entries' => ['id', 'user_id', 'mood', 'score', 'day', 'created_at'],
        'activity_days' => ['user_id', 'kind', 'day'],
        'activity_log' => ['id', 'user_id', 'kind', 'label', 'created_at'],
        'user_game_saves' => ['user_id', 'game', 'revision', 'data', 'updated_at'],
        'guest_imports' => ['user_id', 'guest_id', 'summary', 'created_at'],
        'community_posts' => ['id', 'user_id', 'body', 'created_at'],
        'community_comments' => ['id', 'post_id', 'user_id', 'body', 'created_at'],
        'community_likes' => ['post_id', 'user_id', 'created_at'],
    ];

    /** Not copied: old logins, counters against too many requests and the list of old migrations. */
    public const LEFT_OUT = ['user_sessions', 'rate_limits', 'schema_migrations'];

    /** @return array<string, int> number of rows per table */
    public function import(string $sql, bool $save): array
    {
        $rows = SqlDump::rows($sql, array_keys(self::TABLES));

        DB::beginTransaction();

        try {
            // a second import, or one into a database that is already used, would mix two sets of account numbers
            if (DB::table('users')->lockForUpdate()->exists()) {
                throw new RuntimeException('There are player accounts in this database already. Accounts can only be imported into a database without players.');
            }

            foreach (self::TABLES as $table => $columns) {
                foreach (array_chunk($rows[$table], 200) as $part) {
                    DB::table($table)->insert(array_map(fn (array $row) => $this->convert($table, $row) + array_intersect_key($row, array_flip($columns)), $part));
                }
            }

            $this->check($rows);
            $save ? DB::commit() : DB::rollBack();
        } catch (\Throwable $problem) {
            DB::rollBack();
            throw $problem;
        }

        return array_map(count(...), $rows);
    }

    /** What has another name or shape now. */
    private function convert(string $table, array $row): array
    {
        if ($table === 'users') {
            if (password_get_info($row['password_hash'])['algoName'] !== 'bcrypt') {
                throw new RuntimeException('One password in the file is not stored in the expected way (bcrypt).');
            }

            return ['password' => $row['password_hash'], 'is_active' => $row['status'] === 'active'];
        }

        return $table === 'reward_transactions'
            ? ['game' => preg_match('/^game:([a-z0-9-]+):/', $row['ref'], $m) ? $m[1] : null]
            : [];
    }

    /** Compares the saved rows with the file and the totals with the individual rewards. */
    private function check(array $rows): void
    {
        foreach ($rows as $table => $list) {
            if (DB::table($table)->count() !== count($list)) {
                throw new RuntimeException("The number of rows in \"$table\" is not the same as in the file.");
            }
        }

        $wrong = DB::table('user_progress as p')
            ->leftJoin('reward_transactions as r', 'r.user_id', '=', 'p.user_id')
            ->groupBy('p.user_id', 'p.xp', 'p.points', 'p.ranked_xp')
            ->havingRaw("p.xp <> COALESCE(SUM(r.xp), 0) OR p.points <> COALESCE(SUM(r.points), 0) OR p.ranked_xp <> COALESCE(SUM(IF(r.source = 'server', r.xp, 0)), 0)")
            ->select('p.user_id')->get()->count();

        if ($wrong) {
            throw new RuntimeException("The XP or points of $wrong account(s) do not match their rewards.");
        }
    }
}
