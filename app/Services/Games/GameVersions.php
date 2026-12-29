<?php

namespace App\Services\Games;

use App\Enums\ActivityAction;
use App\Enums\GameStatus;
use App\Enums\VersionStatus;
use App\Exceptions\GameStepException;
use App\Exceptions\PackageRefused;
use App\Models\Admin;
use App\Models\Game;
use App\Models\GameVersion;
use App\Services\ActivityLogger;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Number;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Uploaded ZIP files. Every upload is a new version with its own folder, and players keep the version they have until another
 * one is activated. So a bad or interrupted upload can never damage a game that works.
 */
class GameVersions
{
    /** While a game has one of these, its status shows the result of the last upload. */
    private const PREPARING = [GameStatus::Draft, GameStatus::Ready, GameStatus::Failed, GameStatus::Validating];

    public function __construct(private PackageCheck $check, private PackageStore $store, private ActivityLogger $activity) {}

    /** The answer is a version with the status "ready" or "failed"; a failed one says why and has no files. */
    public function upload(Game $game, UploadedFile $file, Admin $admin): GameVersion
    {
        // the check goes on when somebody closes the page, so nothing stays half finished
        ignore_user_abort(true);
        $this->finishInterrupted();
        $version = $this->start($game, $file, $admin);

        try {
            $report = $this->check->inspect($file->getPathname());
            $stored = $this->store->unpack($file->getPathname(), $report, $game->code, $version->number);
        } catch (PackageRefused $e) {
            return $this->refuse($version, $e->problems, $admin);
        } catch (Throwable $e) {
            report($e);

            return $this->refuse($version, ['PlaySphere could not store the game. Please try again.'], $admin);
        }

        try {
            DB::transaction(function () use ($version, $report, $stored, $admin) {
                $game = Game::withTrashed()->lockForUpdate()->findOrFail($version->game);
                $version->update([
                    'status' => VersionStatus::Ready, 'folder' => $stored['folder'], 'entry' => $report->entry, 'file_count' => count($report->files),
                    'unpacked_bytes' => $report->bytes, 'summary' => ['types' => $report->types, 'notes' => $stored['notes']], 'checked_at' => now(),
                ]);

                // before the first publication the newest good version is the one to preview and publish
                if (in_array($game->status, self::PREPARING, true)) {
                    $game->forceFill(['status' => GameStatus::Ready, 'active_version_id' => $version->id])->save();
                }

                $this->activity->log($admin, ActivityAction::GameUpload, $game, 'Uploaded version '.$version->number.' of the game "'.$game->title.'" ('.$version->file_name.', '.Number::fileSize($version->zip_bytes).', '.count($report->files).' files)');
            });
        } catch (Throwable $e) {
            $this->store->delete((new GameVersion)->forceFill(['folder' => $stored['folder']]));

            throw $e;
        }

        return $version;
    }

    /** Players get this version from now on, also an older one. */
    public function activate(Game $game, GameVersion $version, Admin $admin): void
    {
        DB::transaction(function () use ($game, $version, $admin) {
            $game = Game::lockForUpdate()->findOrFail($game->code);
            $version = GameVersion::lockForUpdate()->findOrFail($version->id);

            if ($version->game !== $game->code || $version->status !== VersionStatus::Ready || ! $this->store->isComplete($version)) {
                throw new GameStepException($game, 'Only a version that was checked and still has its files can be activated.');
            }

            if ($game->active_version_id === $version->id) {
                return;
            }

            $game->forceFill(['active_version_id' => $version->id, 'updated_by' => $admin->id])->save();
            $this->activity->log($admin, ActivityAction::GameVersion, $game, 'Activated version '.$version->number.' of the game "'.$game->title.'"');
        });
    }

    /** Deletes the files of a version that is not in use. The entry stays in the list. */
    public function remove(Game $game, GameVersion $version, Admin $admin): void
    {
        $files = DB::transaction(function () use ($game, $version, $admin) {
            $game = Game::lockForUpdate()->findOrFail($game->code);
            $version = GameVersion::lockForUpdate()->findOrFail($version->id);

            if ($version->game !== $game->code || $version->status !== VersionStatus::Ready || $game->active_version_id === $version->id) {
                throw new GameStepException($game, 'The active version cannot be deleted. Activate another version first.');
            }

            $files = $version->replicate();
            $version->update(['status' => VersionStatus::Removed, 'folder' => null]);
            $this->activity->log($admin, ActivityAction::GameVersionRemove, $game, 'Deleted the files of version '.$version->number.' of the game "'.$game->title.'"');

            return $files;
        });

        $this->store->delete($files);
    }

    /** An upload that never came to an end, for example after a power cut. */
    public function finishInterrupted(): void
    {
        $this->store->clean(config('games.stuck_minutes'));

        foreach (GameVersion::where('status', VersionStatus::Validating)->where('created_at', '<', now()->subMinutes(config('games.stuck_minutes')))->get() as $version) {
            $this->refuse($version, ['The check was interrupted. Upload the ZIP file again.'], null);
        }
    }

    private function start(Game $game, UploadedFile $file, Admin $admin): GameVersion
    {
        $hash = hash_file('sha256', $file->getPathname());

        return DB::transaction(function () use ($game, $file, $admin, $hash) {
            $game = Game::lockForUpdate()->findOrFail($game->code);
            $same = $game->versions()->where('zip_sha256', $hash)->where('status', VersionStatus::Ready)->value('number');

            if ($same) {
                throw ValidationException::withMessages(['package' => "This is exactly the same ZIP file as version $same."]);
            }

            if (in_array($game->status, self::PREPARING, true)) {
                $game->forceFill(['status' => GameStatus::Validating])->save();
            }

            return GameVersion::create([
                'game' => $game->code, 'number' => $game->versions()->max('number') + 1, 'status' => VersionStatus::Validating,
                // only for display, never used as a path
                'file_name' => mb_substr(preg_replace('/[\p{C}\/\\\\]/u', '', mb_scrub($file->getClientOriginalName(), 'UTF-8')), 0, 150) ?: 'game.zip',
                'zip_bytes' => $file->getSize(), 'zip_sha256' => $hash, 'uploaded_by' => $admin->id,
            ]);
        });
    }

    private function refuse(GameVersion $version, array $problems, ?Admin $admin): GameVersion
    {
        DB::transaction(function () use ($version, $problems, $admin) {
            $game = Game::withTrashed()->lockForUpdate()->findOrFail($version->game);
            $version->update(['status' => VersionStatus::Failed, 'problems' => $problems, 'checked_at' => now()]);

            // an earlier good version can still be previewed and published
            if ($game->status === GameStatus::Validating) {
                $game->forceFill(['status' => $game->active_version_id ? GameStatus::Ready : GameStatus::Failed])->save();
            }

            $this->activity->log($admin, ActivityAction::GameUploadRefused, $game, 'Refused version '.$version->number.' of the game "'.$game->title.'" ('.$version->file_name.'): '.$problems[0]);
        });

        return $version;
    }
}
