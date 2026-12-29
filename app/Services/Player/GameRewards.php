<?php

namespace App\Services\Player;

use App\Exceptions\ApiException;
use App\Models\Player;
use App\Services\Games\GameManager;
use App\Support\Clock;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Games run in the browser, so a result from there is only a claim. The browser says which opened game reached its goal and the
 * score; the server decides everything else. The rules are explained in docs/GAME_REWARD_RULES.md.
 */
class GameRewards
{
    public function __construct(private Catalogue $catalogue, private Progress $progress) {}

    /** Returns the token that is needed to report a result. */
    public function open(Player $player, mixed $code): string
    {
        $game = $this->game($code);

        if (! $this->catalogue->available($code)) {
            throw new ApiException('game_unavailable', 'This game is not available right now.', 404);
        }

        $last = DB::table('game_plays')->where('user_id', $player->id)->orderByDesc('id')->first(['game', 'started_at']);
        $again = $last && $last->game === $game->code
            && $last->started_at > Clock::stamp(now()->subSeconds(config('playsphere.game.reopen_seconds')));
        $token = rtrim(strtr(base64_encode(random_bytes(16)), '+/', '-_'), '=');

        DB::table('game_plays')->insert([
            'token' => $token, 'user_id' => $player->id, 'game' => $game->code, 'counted' => ! $again,
            'day' => Clock::today(), 'started_at' => Clock::stamp(),
        ]);

        return $token;
    }

    /**
     * Results: reward, repeat (this game was rewarded today) and cap (daily limit) are recorded as a completed game.
     * early, soon, duplicate and implausible are not.
     */
    public function complete(Player $player, array $in): array
    {
        $game = $this->game($in['game'] ?? null);
        [$token, $event, $score] = [$in['play'] ?? null, $in['event'] ?? null, $in['score'] ?? 0];

        // uploaded and external games always end here: what they say about a result cannot be checked
        if (! $game->earns_rewards || ! $game->completion_verified) {
            throw new ApiException('no_reward', 'This game is not connected to rewards.', 409);
        }

        if (! is_int($event) || $event < 1 || $event > 100000 || ! is_string($token) || ! preg_match('/^[A-Za-z0-9_-]{22}$/D', $token)
            || ! is_int($score) && ! is_float($score) || ! is_finite($score) || $score < 0) {
            throw new ApiException('invalid', 'This game result is not valid.');
        }

        return $this->progress->change($player, fn (int $id) => $this->decide($id, $game, $token, $event, $score));
    }

    private function decide(int $id, object $game, string $token, int $event, int|float $score): array
    {
        $rules = config('playsphere.game');
        $play = DB::table('game_plays')->where('token', $token)->where('user_id', $id)->selectRaw('id, game, UNIX_TIMESTAMP(started_at) AS started')->first();

        if ($play?->game !== $game->code) {
            $this->suspicious('result without an opened game', $id, $game, $score);
            throw new ApiException('unknown_play', 'This game result does not belong to a game you opened. Open the game again.', 409);
        }

        $seconds = now()->getPreciseTimestamp(3) / 1000 - (float) $play->started;

        if ($seconds < $rules['min_seconds']) {
            $this->suspicious('finished after '.round($seconds, 1).' seconds', $id, $game, $score);

            return ['result' => 'early'];
        }

        if ($seconds > $rules['max_seconds']) {
            throw new ApiException('unknown_play', 'This game was opened too long ago. Restart the game to earn rewards again.', 409);
        }

        if ($score < $game->min_score || $score > $game->max_score) {
            $this->suspicious('impossible score', $id, $game, $score);

            return ['result' => 'implausible'];
        }

        if ($was = DB::table('game_completions')->where('play_id', $play->id)->where('event_no', $event)->value('result')) {
            return ['result' => 'duplicate', 'was' => $was];
        }

        $last = DB::table('game_completions')->where('user_id', $id)->where('game', $game->code)->selectRaw('UNIX_TIMESTAMP(MAX(created_at)) AS at')->value('at');
        $gap = $last === null ? INF : now()->getPreciseTimestamp(3) / 1000 - (float) $last;

        if ($gap < $rules['gap_seconds']) {
            return ['result' => 'soon', 'same' => $gap <= 5];
        }

        $result = $this->pay($id, $game, $rules);
        DB::table('game_completions')->insert([
            'user_id' => $id, 'play_id' => $play->id, 'event_no' => $event, 'game' => $game->code, 'score' => (int) $score,
            'seconds' => (int) $seconds, 'result' => $result, 'day' => Clock::today(), 'created_at' => Clock::stamp(),
        ]);

        return ['result' => $result];
    }

    private function pay(int $id, object $game, array $rules): string
    {
        $ref = 'game:'.$game->code.':'.Clock::today();
        $rewards = DB::table('reward_transactions')->where('user_id', $id);

        if ((clone $rewards)->where('ref', $ref)->exists()) {
            return 'repeat';
        }

        if ((clone $rewards)->where('kind', 'game')->where('day', Clock::today())->count() >= $rules['daily_cap']) {
            return 'cap';
        }

        return $this->progress->reward($id, $ref, 'game', 'Completed '.$game->title, ...GameManager::amounts($game)) ? 'reward' : 'repeat';
    }

    private function game(mixed $code): object
    {
        return $this->catalogue->game($code) ?? throw new ApiException('unknown_game', 'This game does not exist.', 404);
    }

    private function suspicious(string $what, int $id, object $game, int|float $score): void
    {
        Log::channel('rewards')->warning('Refused game result: '.$what, ['player' => $id, 'game' => $game->code, 'score' => $score]);
    }
}
