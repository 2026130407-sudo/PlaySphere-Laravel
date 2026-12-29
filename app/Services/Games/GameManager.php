<?php

namespace App\Services\Games;

use App\Enums\ActivityAction;
use App\Enums\GameSource;
use App\Enums\GameStatus;
use App\Exceptions\GameStepException;
use App\Models\Admin;
use App\Models\Game;
use App\Services\ActivityLogger;
use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

/**
 * Creates and changes games. This is the only place that changes the status of a game, together with GameVersions after an
 * upload. Every step locks the game first and saves the change and the activity log together or not at all.
 */
class GameManager
{
    /** Codes that are also addresses in Game Management. */
    private const RESERVED = ['all', 'create', 'uploads', 'activity', 'categories', 'websites'];

    /** The form fields that are written to the log when they change. */
    private const NAMES = ['title' => 'title', 'category' => 'category', 'difficulty' => 'difficulty', 'duration' => 'duration', 'description' => 'short description',
        'full_description' => 'full description', 'controls' => 'instructions', 'tags' => 'tags', 'embed_title' => 'frame title', 'cover_path' => 'cover', 'picture_path' => 'preview picture'];

    public function __construct(private ActivityLogger $activity, private PackageStore $store, private GameImages $images) {}

    /** @param array{details: array, source: GameSource, url: ?string, embed_title: ?string, pictures: array} $in */
    public function create(array $in, Admin $admin): Game
    {
        return DB::transaction(function () use ($in, $admin) {
            $game = new Game($in['details']);
            $game->forceFill($in['pictures'] + [
                'code' => $this->code($in['details']['title']), 'source' => $in['source'], 'status' => GameStatus::Draft,
                'goal' => 'Play for fun', 'position' => Game::withTrashed()->max('position') + 1,
                // nobody can check on the server whether such a game was really finished, so it never earns rewards
                'earns_rewards' => false, 'completion_verified' => false,
                'created_by' => $admin->id, 'updated_by' => $admin->id,
            ]);

            if ($in['source'] === GameSource::External) {
                $this->address($game, $in['url'], $in['embed_title']);
                $game->status = GameStatus::Ready;
            }

            $game->save();
            $this->activity->log($admin, ActivityAction::GameCreate, $game, 'Created the game "'.$game->title.'" ('.$game->source->label().')');

            return $game;
        });
    }

    public function update(Game $game, array $in, Admin $admin): Game
    {
        $old = [];
        $game = $this->step($game, function (Game $game) use ($in, $admin, &$old) {
            Gate::forUser($admin)->authorize('update', $game);
            $old = array_intersect_key($game->getOriginal(), $in['pictures']);
            $game->fill($in['details'])->forceFill($in['pictures']);

            if ($game->source === GameSource::External) {
                if ($game->external_url !== $in['url']) {
                    $this->require($game, $game->status !== GameStatus::Published, 'Unpublish the game before you change its address. The new address has to be previewed first.');
                    $before = $game->external_url;
                    $this->address($game, $in['url'], $in['embed_title']);
                    $this->activity->log($admin, ActivityAction::GameUrl, $game, 'Changed the address of the game "'.$game->title.'" from '.$this->host($before).' to '.$this->host($in['url']));
                }

                $game->embed_title = $in['embed_title'];
            }

            $changed = array_intersect_key(self::NAMES, $game->getDirty());
            $game->updated_by = $admin->id;
            $game->save();

            if ($changed) {
                $this->activity->log($admin, ActivityAction::GameUpdate, $game, 'Edited the game "'.$game->title.'": '.implode(', ', $changed));
            }
        });
        array_map($this->images->delete(...), array_filter($old));

        return $game;
    }

    /** $seen: the administrator says that an external game really ran in the preview. */
    public function publish(Game $game, Admin $admin, bool $seen = false): void
    {
        $this->step($game, function (Game $game) use ($admin, $seen) {
            $this->require($game, $game->status !== GameStatus::Published, 'This game is already published.');
            $this->require($game, $game->status->isPublishable(), match ($game->status) {
                GameStatus::Archived => 'This game is archived. Restore it first.',
                GameStatus::Validating => 'The ZIP file of this game is still being checked.',
                default => 'The ZIP file of this game was refused. Upload a corrected version first.',
            });

            if ($seen && $game->source === GameSource::External) {
                $game->embed_checked_at = now();
            }

            $missing = $this->missing($game);
            $this->require($game, ! $missing, 'This is not possible yet. The game still needs '.implode(', ', $missing).'.');
            $game->forceFill(['status' => GameStatus::Published, 'published_at' => $game->published_at ?? now(), 'published_by' => $admin->id])->save();
            $this->activity->log($admin, ActivityAction::GamePublish, $game, 'Published the game "'.$game->title.'"');
        });
    }

    public function unpublish(Game $game, Admin $admin): void
    {
        $this->change($game, $admin, [GameStatus::Published], GameStatus::Unpublished, ActivityAction::GameUnpublish, 'Unpublished the game "%s"', 'Only a published game can be unpublished.');
    }

    public function draft(Game $game, Admin $admin): void
    {
        $this->change($game, $admin, [GameStatus::Ready, GameStatus::Draft], GameStatus::Draft, ActivityAction::GameDraft, 'Saved the game "%s" as a draft', 'Only a game that is ready for preview can be saved as a draft.');
    }

    public function archive(Game $game, Admin $admin): void
    {
        $this->change($game, $admin, [GameStatus::Published, GameStatus::Unpublished, GameStatus::Draft, GameStatus::Ready, GameStatus::Failed], GameStatus::Archived,
            ActivityAction::GameArchive, 'Archived the game "%s"', 'This game cannot be archived now.');
    }

    /** Back from the archive or after deleting. Players do not see the game until it is published again. */
    public function restore(Game $game, Admin $admin): void
    {
        $this->step($game, function (Game $game) use ($admin) {
            $this->require($game, $game->trashed() || $game->status === GameStatus::Archived, 'This game is not archived.');
            $complete = $game->source !== GameSource::Upload || $game->active_version_id;
            $game->forceFill(['status' => $complete ? GameStatus::Unpublished : GameStatus::Draft, 'deleted_at' => null, 'updated_by' => $admin->id])->save();
            $this->activity->log($admin, ActivityAction::GameRestore, $game, 'Restored the game "'.$game->title.'"');
        });
    }

    /** Only marks the game as deleted. Records of players, versions and files stay, so it can be restored. */
    public function delete(Game $game, Admin $admin): void
    {
        $this->step($game, function (Game $game) use ($admin) {
            $this->require($game, $game->source !== GameSource::Builtin, 'A built-in game is part of PlaySphere and cannot be deleted. You can archive it.');
            $this->require($game, in_array($game->status, [GameStatus::Draft, GameStatus::Failed, GameStatus::Ready, GameStatus::Archived], true), 'Archive this game before you delete it.');
            $game->delete();
            $this->activity->log($admin, ActivityAction::GameDelete, $game, 'Deleted the game "'.$game->title.'" (it can be restored)');
        });
    }

    /** Only for games whose completion the server can check. Empty amounts mean the usual ones. */
    public function rewards(Game $game, bool $earns, ?int $xp, ?int $points, Admin $admin): void
    {
        $this->step($game, function (Game $game) use ($earns, $xp, $points, $admin) {
            $this->require($game, $game->completion_verified && $game->source === GameSource::Builtin,
                'PlaySphere cannot check whether this game was really finished, so it cannot earn XP or points.');
            $game->forceFill([
                'earns_rewards' => $earns, 'updated_by' => $admin->id,
                'reward_xp' => $xp === config('playsphere.game.xp') ? null : $xp,
                'reward_points' => $points === config('playsphere.game.points') ? null : $points,
            ]);

            if (! $game->isDirty(['earns_rewards', 'reward_xp', 'reward_points'])) {
                return;
            }

            $game->save();
            [$xp, $points] = self::amounts($game);
            $this->activity->log($admin, ActivityAction::GameRewards, $game, 'Rewards of the game "'.$game->title.'": '.($earns ? "$xp XP and $points points" : 'off'));
        });
    }

    /** @return array{int, int} XP and points for one reward of this game */
    public static function amounts(object $game): array
    {
        return [$game->reward_xp ?? config('playsphere.game.xp'), $game->reward_points ?? config('playsphere.game.points')];
    }

    /** What a game still needs before it can be published, in words. */
    public function missing(Game $game): array
    {
        $address = $game->source === GameSource::External ? GameAddress::check((string) $game->external_url) : [null, null];

        return array_keys(array_filter([
            'a cover' => ! GameImages::adminUrl($game),
            'a validated ZIP file' => $game->source === GameSource::Upload && ! ($game->activeVersion && $this->store->isComplete($game->activeVersion)),
            'its game file' => $game->source === GameSource::Builtin && ! is_file(public_path("arcade/$game->code.html")),
            'an address on an approved website' => $address[1] !== null,
            'your confirmation in the preview that the external game really runs' => $game->source === GameSource::External && ! $game->embed_checked_at,
        ]));
    }

    private function change(Game $game, Admin $admin, array $from, GameStatus $to, ActivityAction $action, string $text, string $refusal): void
    {
        $this->step($game, function (Game $game) use ($admin, $from, $to, $action, $text, $refusal) {
            $this->require($game, in_array($game->status, $from, true), $refusal);

            if ($game->status !== $to) {
                $game->forceFill(['status' => $to, 'updated_by' => $admin->id])->save();
                $this->activity->log($admin, $action, $game, str_replace('%s', $game->title, $text));
            }
        });
    }

    private function step(Game $game, Closure $change): Game
    {
        DB::transaction(function () use ($game, $change) {
            $change(Game::withTrashed()->lockForUpdate()->findOrFail($game->code));
        });

        return Game::withTrashed()->findOrFail($game->code);
    }

    private function require(Game $game, bool $condition, string $message): void
    {
        if (! $condition) {
            throw new GameStepException($game, $message);
        }
    }

    private function address(Game $game, string $url, ?string $title): void
    {
        [$provider, $problem] = GameAddress::check($url);
        $this->require($game, ! $problem, (string) $problem);
        $game->forceFill(['external_url' => $url, 'provider_id' => $provider->id, 'embed_title' => $title, 'embed_checked_at' => null]);
    }

    private function host(?string $url): string
    {
        return (string) parse_url((string) $url, PHP_URL_HOST);
    }

    /** The web name of a new game. It never changes and is never used twice, also not after deleting. */
    private function code(string $title): string
    {
        $base = trim(substr(Str::slug($title), 0, 34), '-') ?: 'game';
        $code = $base;

        for ($number = 2; in_array($code, self::RESERVED, true) || Game::withTrashed()->whereKey($code)->exists() || is_file(public_path("arcade/$code.html")); $number++) {
            $code = $base.'-'.$number;
        }

        return $code;
    }
}
