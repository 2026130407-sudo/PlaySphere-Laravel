<?php

namespace App\Services\Player;

use App\Exceptions\ApiException;
use App\Models\Player;
use App\Support\Clock;
use Illuminate\Support\Facades\DB;

/** Registered players who want to be listed, ranked by XP that the server itself has awarded. Imported progress does not count. */
class Leaderboard
{
    private const DAYS = ['weekly' => 7, 'monthly' => 30, 'alltime' => null];

    private const PLACES = 50;

    public function show(?Player $me, mixed $period): array
    {
        if (! is_string($period) || ! array_key_exists($period, self::DAYS)) {
            throw new ApiException('invalid', 'Unknown leaderboard.');
        }

        $days = self::DAYS[$period];
        $sums = DB::table('reward_transactions')->where('source', 'server')
            ->when($days, fn ($query) => $query->where('day', '>=', Clock::day(now()->subDays($days - 1))))
            ->groupBy('user_id')->havingRaw('SUM(xp) > 0')
            ->selectRaw('user_id, SUM(xp) AS xp, SUM(GREATEST(points, 0)) AS points, MAX(IF(xp > 0, created_at, NULL)) AS reached');
        // the same XP is the same rank; among equals, whoever got there first is listed first
        $ranked = DB::query()->fromSub($sums, 's')
            ->join('users AS u', fn ($join) => $join->on('u.id', '=', 's.user_id')->where('u.is_active', true))
            ->join('user_profiles AS f', fn ($join) => $join->on('f.user_id', '=', 'u.id')->where('f.show_leaderboard', true))
            ->join('user_progress AS p', 'p.user_id', '=', 'u.id')
            ->leftJoin('avatar_selections AS a', fn ($join) => $join->on('a.user_id', '=', 'u.id')->where('a.is_active', true))
            ->selectRaw('s.user_id, s.xp, s.points, u.username, a.hero, 1 + p.ranked_xp DIV ? AS level, RANK() OVER (ORDER BY s.xp DESC) AS place, ROW_NUMBER() OVER (ORDER BY s.xp DESC, s.reached, u.username) AS position', [config('playsphere.level_xp')]);
        // the first places, and always the player who asks
        $rows = DB::query()->fromSub($ranked, 'r')->where('position', '<=', self::PLACES)->orWhere('user_id', $me?->id)->orderBy('position')->get();

        return [
            'period' => $period,
            'rows' => $rows->map(fn (object $row) => [
                'rank' => $row->place, 'name' => $row->username, 'hero' => $row->hero ?? config('playsphere.avatar.default'), 'level' => (int) $row->level,
                'xp' => (int) $row->xp, 'points' => (int) $row->points, 'you' => $row->user_id === $me?->id,
            ])->all(),
            'hidden' => $me !== null && ! DB::table('user_profiles')->where('user_id', $me->id)->value('show_leaderboard'),
        ];
    }
}
