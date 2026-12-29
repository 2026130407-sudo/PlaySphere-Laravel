<?php

namespace App\Services\Player;

use App\Services\Games\GameImages;
use Illuminate\Support\Facades\DB;

/** What PlaySphere offers, read once per request. Games come from Game Management, everything else from CatalogueSeeder. */
class Catalogue
{
    /** @var array<string, array<string|int, object>> */
    private array $loaded = [];

    /** Every game that ever existed, because old records of players point to it. */
    public function game(mixed $code): ?object
    {
        return is_string($code) ? $this->load('games')[$code] ?? null : null;
    }

    /** A game that players can open now: published, and an external one only while its website is approved. */
    public function available(mixed $code): ?object
    {
        $game = $this->game($code);

        return $game && $game->status === 'published' && ! $game->deleted_at && ($game->source !== 'external' || isset($this->load('game_providers')[$game->provider_id])) ? $game : null;
    }

    /** The library in the form that public/js/catalog.js uses. */
    public function library(): array
    {
        $list = [];

        foreach ($this->load('games') as $game) {
            if ($this->available($game->code)) {
                $list[] = array_filter([
                    'id' => $game->code, 't' => $game->title, 'c' => $game->category, 'dur' => $game->duration, 'd' => $game->description, 'how' => $game->controls,
                    'goal' => $game->goal, 'conn' => (bool) $game->earns_rewards, 'mp' => $game->multiplayer, 'diff' => $game->difficulty ? ucfirst($game->difficulty) : null,
                    'xp' => $game->reward_xp, 'pts' => $game->reward_points, 'full' => $game->full_description, 'tags' => $game->tags,
                    'cover' => GameImages::url($game->code, $game->cover_path, 'cover'), 'pic' => GameImages::url($game->code, $game->picture_path, 'picture'),
                    'src' => $game->source === 'builtin' ? null : $game->source, 'frame' => $game->embed_title,
                ], fn ($value) => $value !== null);
            }
        }

        return $list;
    }

    /** Titles of games that are not in the library any more, but that this player has played. */
    public function formerTitles(int $player): array
    {
        $gone = array_filter($this->load('games'), fn (object $game) => ! $this->available($game->code));

        return $gone ? array_map(fn (string $code) => $gone[$code]->title, DB::table('game_plays')->where('user_id', $player)->whereIn('game', array_map(strval(...), array_keys($gone)))->distinct()->pluck('game', 'game')->all()) : [];
    }

    /** The websites that the frame of the library may show, for a Content-Security-Policy. */
    public function websites(): array
    {
        $used = array_unique(array_column(array_filter($this->load('games'), fn (object $game) => $game->source === 'external' && $this->available($game->code)), 'provider_id'));

        return array_values(array_map(fn (int $id) => 'https://'.$this->load('game_providers')[$id]->domain, $used));
    }

    public function count(): int
    {
        return count(array_filter(array_keys($this->load('games')), fn ($code) => $this->available((string) $code)));
    }

    public function challenge(mixed $code): ?object
    {
        return is_string($code) ? $this->load('challenges')[$code] ?? null : null;
    }

    /** @return array<string, object> */
    public function achievements(): array
    {
        return $this->load('achievements');
    }

    /** Also finds a hero that was saved under an earlier name. */
    public function hero(mixed $code): ?object
    {
        return is_string($code) ? $this->load('avatars')[config('playsphere.avatar.alias')[$code] ?? $code] ?? null : null;
    }

    public function badge(mixed $id): ?object
    {
        return is_int($id) ? $this->load('vault_items')[$id] ?? null : null;
    }

    private function load(string $table): array
    {
        [$key, $order] = in_array($table, ['vault_items', 'game_providers'], true) ? ['id', 'id'] : ['code', 'position'];

        return $this->loaded[$table] ??= DB::table($table)->when($table === 'game_providers', fn ($query) => $query->where('is_active', true))->orderBy($order)->get()->keyBy($key)->all();
    }
}
