<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * A player who has progress, rewards, history or saved games can no longer be deleted by accident in the database.
 * Before, MySQL deleted all of it together with the player. Only the rule of ten foreign keys changes, no row.
 */
return new class extends Migration
{
    private const TABLES = [
        'activity_days', 'activity_log', 'avatar_selections', 'game_completions', 'game_plays',
        'mood_entries', 'reward_transactions', 'user_achievements', 'user_game_saves', 'user_progress',
    ];

    public function up(): void
    {
        $this->rule('RESTRICT');
    }

    public function down(): void
    {
        $this->rule('CASCADE');
    }

    /**
     * MySQL cannot replace a foreign key by one of the same name, so each key gets a temporary name in between.
     * Each step is one statement: a table is never without its key, and a run that was interrupted can be repeated.
     */
    private function rule(string $rule): void
    {
        $prefix = DB::getTablePrefix();
        $keys = array_column(DB::select('select constraint_name as name, delete_rule as rule from information_schema.referential_constraints where constraint_schema = database()'), 'rule', 'name');

        foreach (self::TABLES as $table) {
            $key = "{$prefix}{$table}_user_id_foreign";
            $between = "{$prefix}{$table}_user_id_temporary";

            if (($keys[$key] ?? null) === $rule) {
                continue;
            }

            if (isset($keys[$key])) {
                $this->replace($prefix.$table, $key, $between, $rule);
            }

            $this->replace($prefix.$table, $between, $key, $rule);
        }
    }

    private function replace(string $table, string $old, string $new, string $rule): void
    {
        $users = DB::getTablePrefix().'users';
        DB::statement("ALTER TABLE `$table` DROP FOREIGN KEY `$old`, ADD CONSTRAINT `$new` FOREIGN KEY (`user_id`) REFERENCES `$users` (`id`) ON DELETE $rule");
    }
};
