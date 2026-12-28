<?php

namespace App\Services\Player;

use App\Exceptions\ApiException;
use App\Models\Player;
use App\Support\Clock;
use Illuminate\Support\Facades\DB;

/** Saved games. The content comes from the browser: it is stored as text and never treated as proof of XP. */
class GameSaves
{
    public const SHARED = '_shared';

    public function __construct(private Progress $progress) {}

    public function load(Player $player, mixed $game): array
    {
        $rows = DB::table('user_game_saves')->where('user_id', $player->id)->whereIn('game', [$game = $this->game($game), self::SHARED])->get()->keyBy('game');
        $saves = [];

        foreach ([$game, self::SHARED] as $name) {
            $row = $rows[$name] ?? null;
            $saves[$name] = ['rev' => $row->revision ?? 0, 'data' => (object) ($row ? json_decode($row->data, true) : [])];
        }

        return $saves;
    }

    /** "rev" is the version the browser started from. A newer version on the server is never overwritten. */
    public function store(Player $player, array $in): int
    {
        $game = $this->game($in['game'] ?? null);
        $json = self::json($this->clean($game, $in['data'] ?? null));
        $revision = $in['rev'] ?? null;

        if (! is_int($revision) || $revision < 0) {
            throw new ApiException('invalid', 'This saved game is not valid.');
        }

        return DB::transaction(function () use ($player, $game, $json, $revision) {
            $this->progress->lock($player->id);
            $row = DB::table('user_game_saves')->where('user_id', $player->id)->where('game', $game)->first();
            $have = $row->revision ?? 0;

            if ($row?->data === $json) {
                return $have;
            }

            if ($have !== $revision) {
                throw new ApiException('conflict', 'A newer version of this saved game exists.', 409, ['rev' => $have]);
            }

            DB::table('user_game_saves')->updateOrInsert(['user_id' => $player->id, 'game' => $game], ['revision' => $have + 1, 'data' => $json, 'updated_at' => Clock::stamp()]);

            return $have + 1;
        }, 3);
    }

    /** Only storage keys that belong to this game, with text values. */
    public function clean(string $game, mixed $data): array
    {
        $bad = new ApiException('bad_save', 'This saved game is damaged and was not stored.');

        if (! is_array($data)) {
            throw $bad;
        }

        foreach ($data as $key => $value) {
            if (! in_array((string) $key, config("game_saves.keys.$game"), true) || ! is_string($value) || ! mb_check_encoding($value, 'UTF-8')) {
                throw $bad;
            }
        }

        ksort($data, SORT_STRING);

        if (strlen(json_encode($data, JSON_THROW_ON_ERROR)) > config('game_saves.max_bytes')) {
            throw new ApiException('bad_save', 'This saved game is too large to store.', 413);
        }

        return $data;
    }

    public static function json(array $data): string
    {
        return json_encode((object) $data, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }

    public static function isGame(mixed $game): bool
    {
        return is_string($game) && isset(config('game_saves.keys')[$game]);
    }

    private function game(mixed $game): string
    {
        return self::isGame($game) ? $game : throw new ApiException('unknown_game', 'This game does not exist.', 404);
    }
}
