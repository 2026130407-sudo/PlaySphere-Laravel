<?php

namespace App\Services\Player;

use App\Models\Player;
use App\Support\Clock;
use Carbon\CarbonInterface;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * The only way to change XP, points and achievements.
 * Every change runs in one transaction that first locks the player's progress row, so two requests can never pay twice.
 */
class Progress
{
    public function __construct(private Catalogue $catalogue, private PlayerState $state) {}

    /**
     * Runs $do under the player's lock, then unlocks achievements and reports what is new.
     *
     * @param  callable(int): array  $do
     */
    public function change(Player $player, callable $do): array
    {
        [$result, $events] = DB::transaction(function () use ($player, $do) {
            $before = $this->lock($player->id);
            $result = $do($player->id);

            return [$result, $this->unlockAchievements($player->id, $before->level)];
        }, 3);

        return ['ok' => true] + $result + ['events' => $events, 'state' => $this->state->for($player)];
    }

    public function lock(int $id): object
    {
        return DB::table('user_progress')->where('user_id', $id)->lockForUpdate()->first();
    }

    /**
     * One reward per $ref, guaranteed by a unique key in the database. Returns false when it was already given.
     * $source "import" counts for the player's own XP and level, but never for the leaderboard.
     */
    public function reward(int $id, string $ref, string $kind, string $label, int $xp, int $points, string $source = 'server', ?CarbonInterface $at = null, ?string $day = null): bool
    {
        try {
            DB::table('reward_transactions')->insert([
                'user_id' => $id, 'ref' => $ref, 'kind' => $kind, 'game' => $kind === 'game' ? explode(':', $ref)[1] : null, 'label' => $label,
                'xp' => $xp, 'points' => $points, 'source' => $source, 'day' => $day ?? Clock::today(), 'created_at' => Clock::stamp($at),
            ]);
        } catch (UniqueConstraintViolationException) {
            return false;
        }

        DB::table('user_progress')->where('user_id', $id)->incrementEach(
            ['xp' => $xp, 'points' => $points, 'ranked_xp' => $source === 'server' ? $xp : 0],
            ['updated_at' => Clock::stamp()],
        );

        return true;
    }

    public function log(int $id, string $kind, string $label): void
    {
        DB::table('activity_log')->insert(['user_id' => $id, 'kind' => $kind, 'label' => $label, 'created_at' => Clock::stamp()]);
    }

    /** Remembers that something happened today, for the daily challenges. */
    public function markDay(int $id, string $kind, ?string $day = null): void
    {
        DB::table('activity_days')->insertOrIgnore(['user_id' => $id, 'kind' => $kind, 'day' => $day ?? Clock::today()]);
    }

    /** Returns false when the player already has it. */
    public function achieve(int $id, string $achievement, string $source = 'server', ?string $at = null): bool
    {
        return DB::table('user_achievements')->insertOrIgnore(['user_id' => $id, 'achievement' => $achievement, 'source' => $source, 'unlocked_at' => $at]) === 1;
    }

    /** @return list<array{t: string}> what is new, for the messages on the page */
    public function unlockAchievements(int $id, int $levelBefore): array
    {
        $events = [];
        $now = $this->numbers($id);

        if ($now['level'] > $levelBefore) {
            $this->log($id, 'level', 'Reached Level '.$now['level']);
            $events[] = ['t' => 'level', 'level' => $now['level']];
        }

        foreach ($this->catalogue->achievements() as $code => $achievement) {
            if ($now[$achievement->metric] >= $achievement->target && $this->achieve($id, $code, at: Clock::stamp())) {
                $this->log($id, 'ach', 'Achievement unlocked: '.$code);
                $events[] = ['t' => 'ach', 'name' => $code];
            }
        }

        return $events;
    }

    /** The numbers that achievements are measured by, counted from real records. */
    private function numbers(int $id): array
    {
        $progress = DB::table('user_progress')->where('user_id', $id)->first();
        $done = DB::table('game_completions')->where('user_id', $id)->selectRaw('COUNT(*) AS n, COUNT(DISTINCT game) AS games')->first();

        return [
            'level' => $progress->level,
            'xp' => $progress->xp,
            'games' => $done->n,
            'distinct_games' => $done->games,
            'quests' => DB::table('reward_transactions')->where('user_id', $id)->where('kind', 'quest')->count(),
            'posts' => DB::table('community_posts')->where('user_id', $id)->count(),
        ];
    }
}
