<?php

namespace App\Services\Player;

use App\Models\Player;
use App\Support\Clock;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/** Everything the pages show about one player, in the shape public/js/main.js expects. */
class PlayerState
{
    private const HISTORY_DAYS = 400;

    public function for(Player $player): array
    {
        $id = $player->id;
        $from = Clock::day(now()->subDays(self::HISTORY_DAYS));
        $own = fn (string $table) => DB::table($table)->where('user_id', $id);
        $progress = $own('user_progress')->first();
        $profile = $own('user_profiles')->first();
        $preferences = json_decode($profile->preferences, true) ?: [];
        $done = $own('game_completions')->selectRaw('COUNT(*) AS n, COUNT(DISTINCT game) AS games')->first();

        return $this->avatar($own('avatar_selections')) + $this->achievements($own('user_achievements')) + [
            'ledger' => $own('reward_transactions')->selectRaw('ref AS id, label, xp, points AS pts, day, '.Clock::ms('created_at'))
                ->where(fn ($q) => $q->where('day', '>=', $from)->orWhere('kind', 'vault'))->orderBy('created_at')->orderBy('id')->get(),
            'sessions' => $own('game_completions')->selectRaw('game, day, '.Clock::ms('created_at').', score, seconds AS secs, result AS r')
                ->where('day', '>=', $from)->orderBy('created_at')->orderBy('id')->get(),
            'moods' => $own('mood_entries')->selectRaw('day, mood, score, '.Clock::ms('created_at'))
                ->where('day', '>=', $from)->orderBy('created_at')->orderBy('id')->get(),
            'posts' => $own('community_posts')->selectRaw('id, body AS t, '.Clock::ms('created_at'))->orderByDesc('id')->limit(500)->get(),
            'plays' => $own('game_plays')->selectRaw('game, day, '.Clock::ms('started_at'))->where('counted', true)->orderByDesc('id')->limit(500)->get(),
            'acts' => $own('activity_days')->where('day', '>=', $from)->orderBy('day')->get(['kind', 'day'])->groupBy('kind')
                ->map->pluck('day')->union(['hero' => [], 'social' => []]),
            'log' => $this->log($own('activity_log'), $preferences['goalLog'] ?? []),
            'bio' => $profile->bio,
            'profile' => ['name' => $profile->full_name, 'email' => $player->email, 'dob' => $profile->birth_date ?? '', 'gender' => $profile->gender],
            'since' => $player->created_at->getTimestampMs(),
            'set' => (object) ($preferences['set'] ?? []),
            'goals' => (object) ($preferences['goals'] ?? []),
            'mygoals' => $preferences['mygoals'] ?? [],
            'avAnn' => $preferences['avAnn'] ?? [],
            'reminded' => $preferences['reminded'] ?? '',
            'liked' => [],
            'cm' => (object) [],
            'totals' => [
                'xp' => $progress->xp, 'points' => $progress->points, 'rankedXp' => $progress->ranked_xp, 'level' => $progress->level,
                'games' => $done->n, 'distinct' => $done->games,
                'opened' => $own('game_plays')->where('counted', true)->count(),
                'quests' => $own('reward_transactions')->where('kind', 'quest')->count(),
            ],
            'imported' => $own('guest_imports')->exists(),
        ];
    }

    private function avatar(Builder $rows): array
    {
        $rows = $rows->selectRaw('hero, aura, realm, is_active, '.Clock::ms('updated_at'))->get();
        $current = $rows->firstWhere('is_active', 1);

        return [
            'hero' => $current->hero ?? config('playsphere.avatar.default'),
            'looks' => (object) $rows->mapWithKeys(fn ($r) => [$r->hero => ['aura' => $r->aura, 'realm' => $r->realm, 'ts' => $r->ts]])->all(),
            'loadout' => $current ? ['char' => $current->hero, 'aura' => $current->aura, 'realm' => $current->realm, 'ts' => $current->ts] : null,
        ];
    }

    private function achievements(Builder $rows): array
    {
        $rows = $rows->selectRaw('achievement, '.Clock::ms('unlocked_at'))->orderBy('id')->get();

        return ['seen' => $rows->pluck('achievement'), 'achAt' => (object) $rows->whereNotNull('ts')->pluck('ts', 'achievement')->all()];
    }

    private function log(Builder $rows, array $goals): array
    {
        return $rows->selectRaw('kind AS t, label, '.Clock::ms('created_at'))->orderByDesc('id')->limit(300)->get()
            ->map(fn ($row) => (array) $row)->concat(array_map(fn ($goal) => ['t' => 'goal'] + $goal, $goals))
            ->sortBy('ts')->values()->all();
    }
}
