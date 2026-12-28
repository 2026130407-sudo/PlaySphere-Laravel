<?php

namespace App\Services\Player;

use App\Exceptions\ApiException;
use App\Models\Player;
use App\Support\Clock;
use App\Support\Limits;
use Illuminate\Support\Facades\DB;

/** Daily challenges, mood check-ins and the Rewards Vault. A new day starts at midnight in Malaysia. */
class DailyRewards
{
    public function __construct(private Catalogue $catalogue, private Progress $progress) {}

    /** The task has to be finished first; the server looks at the records of today. */
    public function claim(Player $player, mixed $code): array
    {
        $challenge = $this->catalogue->challenge($code) ?? throw new ApiException('unknown_quest', 'This challenge does not exist.', 404);

        return $this->progress->change($player, function (int $id) use ($challenge) {
            if ($this->reached($id, $challenge->metric) < $challenge->target) {
                throw new ApiException('not_finished', 'Finish the task first to claim this reward.', 409);
            }

            if (! $this->progress->reward($id, 'quest:'.$challenge->code.':'.Clock::today(), 'quest', $challenge->title, $challenge->xp, 0)) {
                throw new ApiException('claimed', 'Already claimed today.', 409);
            }

            return [];
        });
    }

    private function reached(int $id, string $metric): int
    {
        $today = fn (string $table) => DB::table($table)->where('user_id', $id)->where('day', Clock::today());

        return match ($metric) {
            'mood' => $today('mood_entries')->count(),
            'completions' => $today('game_completions')->count(),
            'distinct_games' => $today('game_completions')->distinct()->count('game'),
            'hero', 'social' => $today('activity_days')->where('kind', $metric)->count(),
        };
    }

    public function mood(Player $player, mixed $mood): array
    {
        $score = is_string($mood) ? config('playsphere.moods')[$mood] ?? null : null;

        if ($score === null) {
            throw new ApiException('invalid', 'Please choose one of the moods.');
        }

        Limits::check('mood:'.$player->id, 60, 86400);

        return $this->progress->change($player, function (int $id) use ($mood, $score) {
            DB::table('mood_entries')->insert(['user_id' => $id, 'mood' => $mood, 'score' => $score, 'day' => Clock::today(), 'created_at' => Clock::stamp()]);

            return ['first' => $this->progress->reward($id, 'mood:'.Clock::today(), 'mood', 'Daily mood check-in', config('playsphere.mood_xp'), 0)];
        });
    }

    /** Badges are paid with points; XP is never spent. */
    public function collect(Player $player, mixed $badge): array
    {
        $badge = $this->catalogue->badge($badge) ?? throw new ApiException('unknown_badge', 'This badge does not exist.', 404);

        return $this->progress->change($player, function (int $id) use ($badge) {
            if (DB::table('reward_transactions')->where('user_id', $id)->where('ref', 'vault:'.$badge->id)->exists()) {
                throw new ApiException('owned', 'Already in your collection.', 409);
            }

            if (DB::table('user_progress')->where('user_id', $id)->value('points') < $badge->cost) {
                throw new ApiException('no_points', 'Not enough points yet. Play games and claim quests!', 409);
            }

            $this->progress->reward($id, 'vault:'.$badge->id, 'vault', 'Unlocked '.$badge->name, 0, -$badge->cost);

            return [];
        });
    }
}
