<?php

namespace App\Services\Player;

use Illuminate\Support\Facades\DB;

/** What PlaySphere offers, read once per request from the tables that CatalogueSeeder fills. */
class Catalogue
{
    /** @var array<string, array<string|int, object>> */
    private array $loaded = [];

    public function game(mixed $code): ?object
    {
        return is_string($code) ? $this->load('games')[$code] ?? null : null;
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
        $key = $table === 'vault_items' ? 'id' : 'code';

        return $this->loaded[$table] ??= DB::table($table)->orderBy($key === 'id' ? 'id' : 'position')->get()->keyBy($key)->all();
    }
}
