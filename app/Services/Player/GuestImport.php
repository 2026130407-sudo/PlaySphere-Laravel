<?php

namespace App\Services\Player;

use App\Exceptions\ApiException;
use App\Models\Player;
use App\Services\Games\GameManager;
use App\Support\Clean;
use App\Support\Clock;
use App\Support\Limits;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Adds the progress of a guest, which was kept in a browser, to an account. Once per account and once per guest.
 * Browser data can be edited by its owner, so no number is taken over: each record has to match a PlaySphere rule, and XP and
 * points are worked out again. Everything is marked "import": it counts for the player, but never for the leaderboard.
 */
class GuestImport
{
    /** @var array<string, int> */
    private array $sum;

    private int $id;

    public function __construct(
        private Catalogue $catalogue,
        private Progress $progress,
        private PlayerState $state,
        private AvatarChoice $avatar,
        private ProfileSettings $settings,
        private GameSaves $saves,
    ) {}

    /** The preview does the real work and then undoes it, so its numbers are exact. */
    public function preview(Player $player, array $in): array
    {
        $this->check($player, $in);
        DB::beginTransaction();

        try {
            return ['summary' => $this->run($player, $in)];
        } finally {
            DB::rollBack();
        }
    }

    public function import(Player $player, array $in): array
    {
        $this->check($player, $in);

        return ['summary' => DB::transaction(fn () => $this->run($player, $in)), 'state' => $this->state->for($player)];
    }

    private function check(Player $player, array $in): void
    {
        if (! is_string($in['guestId'] ?? null) || ! preg_match('/^[a-f0-9]{32}$/D', $in['guestId']) || ! is_array($in['state'] ?? null)) {
            throw new ApiException('invalid', 'The guest progress could not be read. It stays in this browser.');
        }

        Limits::check('import:'.$player->id, 30, 3600);
    }

    private function run(Player $player, array $in): array
    {
        $this->id = $player->id;
        $this->sum = ['rewards' => 0, 'games' => 0, 'moods' => 0, 'badges' => 0, 'achievements' => 0, 'looks' => 0, 'saves' => 0, 'skipped' => 0];
        $before = $this->progress->lock($this->id);

        if (DB::table('guest_imports')->where('user_id', $this->id)->exists()) {
            throw new ApiException('imported', 'Guest progress was already added to this account once.', 409);
        }

        if (DB::table('guest_imports')->where('guest_id', $in['guestId'])->exists()) {
            throw new ApiException('imported', 'This guest progress already belongs to an account.', 409);
        }

        $state = $in['state'];
        $this->rewards($this->list($state, 'ledger', 6000));
        $this->games($this->list($state, 'sessions', 3000));
        $this->moods($this->list($state, 'moods', 2000));
        $this->days($state['acts'] ?? null);
        $this->achievements($state);
        $this->looks(is_array($state['looks'] ?? null) ? $state['looks'] : [], $in['hero'] ?? '');
        $this->profile($state);
        $this->gameSaves(is_array($in['saves'] ?? null) ? $in['saves'] : []);

        $after = $this->progress->lock($this->id);
        $this->sum += ['xp' => $after->xp - $before->xp, 'points' => $after->points - $before->points];
        DB::table('guest_imports')->insert(['user_id' => $this->id, 'guest_id' => $in['guestId'], 'summary' => json_encode($this->sum), 'created_at' => Clock::stamp()]);
        $this->progress->unlockAchievements($this->id, $before->level);

        return $this->sum;
    }

    private function rewards(array $entries): void
    {
        $game = config('playsphere.game');
        $perDay = DB::table('reward_transactions')->where('user_id', $this->id)->where('kind', 'game')->groupBy('day')->selectRaw('day, COUNT(*) AS n')->pluck('n', 'day')->all();
        $badges = [];

        foreach ($entries as $entry) {
            $ref = is_string($entry['id'] ?? null) ? $entry['id'] : '';
            $parts = explode(':', $ref);
            [$kind, $what, $day, $count] = [$parts[0], $parts[1] ?? '', end($parts), count($parts)];

            if ($kind === 'vault' && $count === 2 && ctype_digit($what) && ($badge = $this->catalogue->badge((int) $what)) && $what === (string) $badge->id) {
                $badges[$badge->id] = $entry['ts'] ?? 0;

                continue;
            }

            $item = $kind === 'game' ? $this->catalogue->game($what) : $this->catalogue->challenge($what);
            $reward = match (true) {
                ! $this->isPossibleDay($day) => null,
                $kind === 'game' && $count === 3 && $item?->earns_rewards => ($perDay[$day] ?? 0) < $game['daily_cap'] ? ['Completed '.$item->title, ...GameManager::amounts($item)] : null,
                $kind === 'quest' && $count === 3 && $item !== null => [$item->title, $item->xp, 0],
                $kind === 'mood' && $count === 2 => ['Daily mood check-in', config('playsphere.mood_xp'), 0],
                $kind === 'post' && $count === 2 => ['First community post of the day', config('playsphere.post_xp'), 0],
                default => null,
            };

            if ($reward && $this->progress->reward($this->id, $ref, $kind, $reward[0], $reward[1], $reward[2], 'import', $this->moment($entry['ts'] ?? 0, $day), $day)) {
                $this->sum['rewards']++;
                $kind === 'game' && $perDay[$day] = ($perDay[$day] ?? 0) + 1;
            } else {
                $this->sum['skipped']++;
            }
        }

        // badges are paid with the points that were just worked out again
        foreach ($badges as $id => $ms) {
            $badge = $this->catalogue->badge($id);
            $at = is_numeric($ms) && $ms > 0 && $ms / 1000 <= now()->getTimestamp() ? Clock::fromSeconds($ms / 1000) : now();
            $paid = $this->progress->lock($this->id)->points >= $badge->cost
                && $this->progress->reward($this->id, "vault:$id", 'vault', 'Unlocked '.$badge->name, 0, -$badge->cost, 'import', $at, Clock::day($at));
            $this->sum[$paid ? 'badges' : 'skipped']++;
        }
    }

    private function games(array $entries): void
    {
        $rows = [];

        foreach ($entries as $entry) {
            $game = $this->catalogue->game($entry['game'] ?? null);

            if (! $game?->earns_rewards || ! $this->isPossibleDay($day = $entry['day'] ?? null)) {
                $this->sum['skipped']++;

                continue;
            }

            $rows[] = [
                'user_id' => $this->id, 'game' => $game->code, 'score' => Clean::int($entry['score'] ?? 0, 0, 1000000000, 0), 'seconds' => Clean::int($entry['secs'] ?? 0, 0, 86400, 0),
                'result' => in_array($entry['r'] ?? '', ['reward', 'repeat', 'cap'], true) ? $entry['r'] : 'repeat',
                'source' => 'import', 'day' => $day, 'created_at' => Clock::stamp($this->moment($entry['ts'] ?? 0, $day)),
            ];
        }

        $this->insert('game_completions', $rows, 'games');
    }

    private function moods(array $entries): void
    {
        $rows = [];

        foreach ($entries as $entry) {
            $mood = is_string($entry['mood'] ?? null) ? $entry['mood'] : '';
            $score = config('playsphere.moods')[$mood] ?? null;

            if ($score === null || ! $this->isPossibleDay($day = $entry['day'] ?? null)) {
                $this->sum['skipped']++;

                continue;
            }

            $rows[] = ['user_id' => $this->id, 'mood' => $mood, 'score' => $score, 'day' => $day, 'created_at' => Clock::stamp($this->moment($entry['ts'] ?? 0, $day))];
        }

        $this->insert('mood_entries', $rows, 'moods');
    }

    private function insert(string $table, array $rows, string $what): void
    {
        foreach (array_chunk($rows, 500) as $chunk) {
            DB::table($table)->insert($chunk);
        }

        $this->sum[$what] = count($rows);
    }

    private function days(mixed $acts): void
    {
        foreach (['hero', 'social'] as $kind) {
            foreach (array_slice(is_array($acts[$kind] ?? null) ? $acts[$kind] : [], 0, 1000) as $day) {
                $this->isPossibleDay($day) && $this->progress->markDay($this->id, $kind, $day);
            }
        }
    }

    private function achievements(array $state): void
    {
        $seen = array_filter(is_array($state['seen'] ?? null) ? $state['seen'] : [], 'is_string');
        $first = strtotime(config('playsphere.import_first_day'));

        foreach (array_intersect(array_keys($this->catalogue->achievements()), $seen) as $code) {
            $ms = $state['achAt'][$code] ?? 0;
            $at = is_numeric($ms) && $ms / 1000 > $first && $ms / 1000 <= now()->getTimestamp() ? Clock::stamp(Clock::fromSeconds($ms / 1000)) : null;
            $this->progress->achieve($this->id, $code, 'import', $at) && $this->sum['achievements']++;
        }
    }

    /** Heroes are taken over only when the account has not chosen one itself. */
    private function looks(array $looks, mixed $current): void
    {
        if (DB::table('activity_log')->where('user_id', $this->id)->where('kind', 'avatar')->exists()) {
            return;
        }

        $chosen = [];

        foreach (array_slice($looks, 0, 60, true) as $code => $look) {
            if (is_array($look) && $hero = $this->catalogue->hero((string) $code)) {
                $chosen[$hero->code] = $look;
            }
        }

        $current = $this->catalogue->hero($current);
        $current && $chosen += [$current->code => []];

        foreach ($chosen as $code => $look) {
            $aura = AvatarChoice::isAura($look['aura'] ?? null) ? $look['aura'] : '';
            $realm = AvatarChoice::isRealm($look['realm'] ?? null) ? $look['realm'] : $this->catalogue->hero($code)->default_realm;
            $this->avatar->store($this->id, $code, $aura, $realm);
            $this->sum['looks']++;
        }

        $current && $this->avatar->activate($this->id, $current->code);
    }

    /** What the account already says about itself always wins. */
    private function profile(array $state): void
    {
        $have = DB::table('user_profiles')->where('user_id', $this->id)->first();
        $guest = is_array($state['profile'] ?? null) ? $state['profile'] : [];
        $born = $guest['dob'] ?? '';

        DB::table('user_profiles')->where('user_id', $this->id)->update([
            'bio' => $have->bio !== '' ? $have->bio : Clean::text($state['bio'] ?? '', 200, true),
            'full_name' => $have->full_name !== '' ? $have->full_name : Clean::text($guest['name'] ?? '', 60),
            'birth_date' => $have->birth_date ?? (Clock::isDay($born) && $born >= '1900-01-01' && $born <= Clock::today() ? $born : null),
            'gender' => $have->gender !== '' ? $have->gender : (in_array($guest['gender'] ?? '', ProfileSettings::GENDERS, true) ? $guest['gender'] : ''),
        ]);

        $goals = array_values(array_filter($this->list($state, 'log', 300), fn (array $entry) => ($entry['t'] ?? '') === 'goal'));
        $new = ProfileSettings::clean(['goalLog' => $goals] + array_intersect_key($state, array_flip(['set', 'goals', 'mygoals', 'avAnn'])));
        $this->settings->storePreferences($this->id, (json_decode($have->preferences, true) ?: []) + $new);
    }

    /** A damaged save is skipped, and an existing save of the account always wins. */
    private function gameSaves(array $saves): void
    {
        $have = DB::table('user_game_saves')->where('user_id', $this->id)->pluck('game')->all();

        foreach ($saves as $game => $data) {
            if (! GameSaves::isGame($game) || in_array($game, $have, true)) {
                $this->sum['skipped']++;

                continue;
            }

            try {
                $data = $this->saves->clean($game, $data);
            } catch (ApiException) {
                $this->sum['skipped']++;

                continue;
            }

            if ($data) {
                DB::table('user_game_saves')->insert(['user_id' => $this->id, 'game' => $game, 'revision' => 1, 'data' => GameSaves::json($data), 'updated_at' => Clock::stamp()]);
                $game !== GameSaves::SHARED && $this->sum['saves']++;
            }
        }
    }

    /** @return list<array> */
    private function list(array $state, string $name, int $max): array
    {
        return array_slice(array_values(array_filter(is_array($state[$name] ?? null) ? $state[$name] : [], 'is_array')), 0, $max);
    }

    private function isPossibleDay(mixed $day): bool
    {
        return Clock::isDay($day) && $day >= config('playsphere.import_first_day') && $day <= Clock::today();
    }

    /** The time of the browser is kept only if it fits the day of the record. */
    private function moment(mixed $ms, string $day): CarbonInterface
    {
        $seconds = is_numeric($ms) ? (float) $ms / 1000 : 0;
        $noon = strtotime("$day 04:00:00 UTC"); // 12:00 in Malaysia
        $now = now()->getTimestamp();

        return Clock::fromSeconds($seconds > 0 && abs($seconds - $noon) < 129600 && $seconds <= $now ? $seconds : min($noon, $now));
    }
}
