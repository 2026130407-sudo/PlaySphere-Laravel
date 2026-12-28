<?php

namespace Tests\Feature\Player;

use App\Models\Player;
use App\Services\Player\SqlDump;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Testing\PendingCommand;
use Tests\PlayerTestCase;

/** Import of the accounts from before Laravel. Every person in this file is made up. */
class LegacyImportTest extends PlayerTestCase
{
    private const COLUMNS = [
        'users' => 'id,public_id,username,username_key,email,email_key,password_hash,status,created_at,last_login_at',
        'user_profiles' => 'user_id,bio,full_name,birth_date,gender,show_leaderboard,show_community,preferences,updated_at',
        'user_progress' => 'user_id,xp,points,ranked_xp,level,updated_at',
        'avatar_selections' => 'user_id,hero,aura,realm,is_active,updated_at',
        'game_plays' => 'id,token,user_id,game,counted,day,started_at',
        'game_completions' => 'id,user_id,play_id,event_no,game,score,seconds,result,source,day,created_at',
        'reward_transactions' => 'id,user_id,ref,kind,label,xp,points,source,day,created_at',
        'user_achievements' => 'user_id,achievement,source,unlocked_at', 'mood_entries' => 'id,user_id,mood,score,day,created_at',
        'activity_days' => 'user_id,kind,day', 'activity_log' => 'id,user_id,kind,label,created_at',
        'user_game_saves' => 'user_id,game,revision,data,updated_at', 'guest_imports' => 'user_id,guest_id,summary,created_at',
        'community_posts' => 'id,user_id,body,created_at', 'community_comments' => 'id,post_id,user_id,body,created_at', 'community_likes' => 'post_id,user_id,created_at',
        'user_sessions' => 'token_hash,user_id',
    ];

    private function dump(array $changes = []): string
    {
        $hash = Hash::make('Old-password-1');
        $t = "'2026-12-01 10:00:00.123'";
        $rows = $changes + [
            'users' => "(5,'aaaaaaaaaaaaaaaa','Mira','mira','mira@example.test','mira@example.test','$hash','active',$t,NULL),(9,'bbbbbbbbbbbbbbbb','Theo','theo','theo@example.test','theo@example.test','$hash','disabled',$t,$t)",
            'user_profiles' => "(5,'It\\'s a \\\"bio\\\"\\nwith (brackets), commas; and é 🎮','Mira','2001-02-03','Female',0,1,'{\\\"set\\\": {\\\"theme\\\": \\\"light\\\"}}',$t),(9,'','',NULL,'',1,1,'{}',$t)",
            'user_progress' => "(5,1150,75,150,$t),(9,0,0,0,$t)",
            'avatar_selections' => "(5,'nyx','','none',1,$t),(5,'armor-f4','frost','none',NULL,$t),(9,'solaris','','none',1,$t)",
            'game_plays' => "(3,'tttttttttttttttttttttt',5,'2048',1,'2026-12-01',$t)",
            'game_completions' => "(1,5,3,1,'2048',20000,60,'reward','server','2026-12-01',$t)",
            'reward_transactions' => "(1,5,'game:2048:2026-12-01','game','2048',150,75,'server','2026-12-01',$t),(2,5,'mood:2026-11-01','mood','Mood',1000,0,'import','2026-11-01',$t)",
            'user_game_saves' => "(5,'2048',4,'{\\\"k\\\":\\\"a\\\\\\\\b\\\"}',$t)",
            'community_posts' => "(7,5,'Hello',$t)", 'community_comments' => "(1,7,9,'Hi',$t)", 'community_likes' => "(7,9,$t)",
            'user_sessions' => "('secret',5)",
        ];
        $sql = "-- MySQL dump\n";

        foreach (self::COLUMNS as $table => $columns) {
            $sql .= "DROP TABLE IF EXISTS `$table`;\nCREATE TABLE `$table` (\n".implode(",\n", array_map(fn ($c) => "  `$c` text", explode(',', $columns))).",\n  PRIMARY KEY (`x`)\n) ENGINE=InnoDB;\n";
            // mysqldump names the columns when one of them is calculated
            $named = $table === 'user_progress' ? ' (`user_id`, `xp`, `points`, `ranked_xp`, `updated_at`)' : '';
            $sql .= isset($rows[$table]) ? "INSERT INTO `$table`$named VALUES $rows[$table];\n" : '';
        }

        return $sql;
    }

    private function import(string $sql, bool $check = false): PendingCommand
    {
        $file = tempnam(sys_get_temp_dir(), 'dump');
        file_put_contents($file, $sql);
        $this->beforeApplicationDestroyed(fn () => @unlink($file));

        return $this->artisan('players:import', ['file' => $file, '--dry-run' => $check]);
    }

    public function test_accounts_keep_their_number_password_progress_and_texts(): void
    {
        $this->import($this->dump())->assertSuccessful()->expectsOutputToContain('imported')->run();
        $mira = Player::findOrFail(5);
        $this->assertTrue(Hash::check('Old-password-1', $mira->password));
        $this->assertSame(['Mira', true, '2026-12-01 10:00:00.123'], [$mira->username, $mira->is_active, $mira->created_at->format('Y-m-d H:i:s.v')]);
        $this->assertFalse(Player::findOrFail(9)->is_active);
        $this->assertSame(2, $this->progress($mira)->level);
        $this->assertBalanced($mira);

        $this->api('auth/login', ['login' => 'Mira', 'password' => 'Old-password-1'])->assertOk();
        $state = $this->getJson('/api/state')->assertOk()->json('state');
        $this->assertSame(["It's a \"bio\"\nwith (brackets), commas; and é 🎮", 'light', 'nyx', 1150, 150], [$state['bio'], $state['set']['theme'], $state['hero'], $state['totals']['xp'], $state['totals']['rankedXp']]);
        $this->assertSame('{"k":"a\\\\b"}', DB::table('user_game_saves')->value('data'));
        $this->assertSame('2048', DB::table('reward_transactions')->where('id', 1)->value('game'));
        // new accounts continue after the highest old number
        $this->assertGreaterThan(9, $this->player('Newer')->id);
        $this->api('auth/login', ['login' => 'Theo', 'password' => 'Old-password-1'])->assertUnauthorized();
    }

    public function test_the_check_saves_nothing_and_a_second_import_is_refused(): void
    {
        $this->import($this->dump(), true)->assertSuccessful()->expectsOutputToContain('Nothing was saved')->run();
        $this->assertSame(0, Player::count());
        $this->import($this->dump())->assertSuccessful()->run();
        $this->import($this->dump())->assertFailed()->expectsOutputToContain('already')->run();
        $this->assertSame(2, Player::count());
    }

    public function test_a_wrong_file_changes_nothing_and_shows_no_private_data(): void
    {
        $t = "'2026-12-01 10:00:00.123'";
        $wrong = [
            'no backup' => ['hello', 'not in this file'],
            'progress without rewards' => [$this->dump(['user_progress' => "(5,99999,75,150,$t),(9,0,0,0,$t)"]), 'do not match'],
            'unknown hero' => [$this->dump(['avatar_selections' => "(5,'nobody','','none',1,$t)"]), 'refused a row'],
            'other password format' => [$this->dump(['users' => "(5,'aaaaaaaaaaaaaaaa','Mira','mira','mira@example.test','mira@example.test','plain-text','active',$t,NULL)"]), 'bcrypt'],
            'cut off' => [substr($this->dump(), 0, strpos($this->dump(), "'theo@example.test'") + 5), 'not in this file'],
        ];

        foreach ($wrong as $name => [$sql, $message]) {
            $this->import($sql)->assertFailed()->expectsOutputToContain($message)->doesntExpectOutputToContain('example.test')->run();
            $this->assertSame([0, 0], [Player::count(), DB::table('reward_transactions')->count()], $name);
        }
    }

    public function test_text_that_looks_like_sql_stays_text(): void
    {
        $sql = "CREATE TABLE `t` (\n  `a` text,\n  `b` int\n) ENGINE=x;\nINSERT INTO `t` VALUES ('x\\'),(1);\\nDROP TABLE `users`; -- ''',-1.5),(NULL,0);\n";
        $this->assertSame(['t' => [['a' => "x'),(1);\nDROP TABLE `users`; -- '", 'b' => '-1.5'], ['a' => null, 'b' => '0']]], SqlDump::rows($sql, ['t']));
    }
}
