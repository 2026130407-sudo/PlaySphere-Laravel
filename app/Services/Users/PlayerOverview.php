<?php

namespace App\Services\Users;

use App\Models\Admin;
use App\Models\Player;
use App\Services\Player\Catalogue;
use App\Support\Clock;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/** Everything the page of one user shows. Only reads: XP and points are changed by App\Services\Player\Progress alone. */
class PlayerOverview
{
    public function __construct(private Catalogue $catalogue) {}

    public function for(Player $player, Admin $viewer): array
    {
        $own = fn (string $table) => DB::table($table)->where('user_id', $player->id);
        $progress = $own('user_progress')->first();
        $done = $own('game_completions')->selectRaw('count(*) as total, count(distinct game) as games, max(created_at) as latest')->first();
        $earned = $own('reward_transactions')->selectRaw('coalesce(sum(xp), 0) as xp, coalesce(sum(case when points > 0 then points end), 0) as points, coalesce(-sum(case when points < 0 then points end), 0) as spent')->first();
        $step = config('playsphere.level_xp');
        $xp = (int) ($progress->xp ?? 0);

        return [
            'xp' => $xp,
            'points' => (int) ($progress->points ?? 0),
            'level' => (int) ($progress->level ?? 1),
            'levelPart' => $xp % $step,
            'levelStep' => $step,
            'rankedXp' => (int) ($progress->ranked_xp ?? 0),
            'earnedXp' => (int) $earned->xp,
            'earnedPoints' => (int) $earned->points,
            'spentPoints' => (int) $earned->spent,
            // the balance is stored, the history explains it
            'balanced' => $xp === (int) $earned->xp && (int) ($progress->points ?? 0) === $earned->points - $earned->spent,
            'completed' => (int) $done->total,
            'differentGames' => (int) $done->games,
            'opened' => $own('game_plays')->where('counted', true)->count(),
            'games' => $this->games($own('game_completions')),
            'achievements' => $this->achievements($own('user_achievements')),
            'challenges' => $this->challenges($own),
            'claimed' => $own('reward_transactions')->where('kind', 'quest')->count(),
            'badges' => $own('reward_transactions')->where('kind', 'vault')->count(),
            'avatar' => $this->avatar($own('avatar_selections')->where('is_active', true)->first()),
            'moods' => $viewer->can('view-player-moods') ? $this->moods($own('mood_entries')) : null,
        ];
    }

    public function title(?string $game): string
    {
        return $this->catalogue->game($game)->title ?? (string) $game;
    }

    /** The games this player finished, the latest first. */
    private function games(Builder $rows): array
    {
        return $rows->groupBy('game')->selectRaw('game, count(*) as total, max(score) as best, max(created_at) as latest')
            ->orderByDesc('latest')->orderBy('game')->limit(10)->get()
            ->map(fn (object $row) => ['title' => $this->title($row->game), 'total' => (int) $row->total, 'best' => $row->best === null ? null : (int) $row->best, 'latest' => Carbon::parse($row->latest, 'UTC')])->all();
    }

    /** Every achievement there is: first the earned ones. An imported one has no time. */
    private function achievements(Builder $rows): array
    {
        $own = $rows->get()->keyBy('achievement');

        return collect($this->catalogue->achievements())->map(fn (object $item) => [
            'name' => $item->code,
            'text' => $item->description,
            'earned' => $own->has($item->code),
            'at' => ($at = $own->get($item->code)?->unlocked_at) ? Carbon::parse($at, 'UTC') : null,
        ])->sortByDesc('earned')->values()->all();
    }

    /** The daily challenges and which of them were claimed today (a day in Malaysia). */
    private function challenges(callable $own): array
    {
        $today = $own('reward_transactions')->where('kind', 'quest')->where('day', Clock::today())->pluck('ref')->all();

        return DB::table('challenges')->orderBy('position')->get()->map(fn (object $item) => [
            'title' => $item->title, 'text' => $item->description, 'xp' => $item->xp, 'claimed' => in_array('quest:'.$item->code.':'.Clock::today(), $today, true),
        ])->all();
    }

    private function avatar(?object $chosen): array
    {
        $hero = $this->catalogue->hero($chosen->hero ?? null) ?? $this->catalogue->hero(config('playsphere.avatar.default'));

        return [
            'name' => $hero->name ?? 'Not chosen',
            'role' => $hero->role ?? '',
            'picture' => $hero && is_file(public_path($file = "assets/avatars/characters/thumbs/$hero->code.webp")) ? asset($file) : null,
            'glow' => config('playsphere.avatar.auras')[$chosen->aura ?? ''] ?? null,
            'chosen' => $chosen !== null,
        ];
    }

    /** How often each mood was chosen. Single check-ins are not listed. */
    private function moods(Builder $rows): array
    {
        $rows = $rows->groupBy('mood')->selectRaw('mood, count(*) as total, max(day) as latest')->orderByDesc('total')->orderBy('mood')->get();

        return ['counts' => $rows->mapWithKeys(fn (object $row) => [$row->mood => (int) $row->total])->all(), 'total' => (int) $rows->sum('total'), 'latest' => $rows->max('latest')];
    }
}
