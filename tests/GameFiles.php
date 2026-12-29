<?php

namespace Tests;

use App\Enums\GameSource;
use App\Enums\RoleName;
use App\Models\Admin;
use App\Models\Game;
use App\Models\GameVersion;
use App\Services\Games\GameManager;
use App\Services\Games\GameVersions;
use Database\Seeders\CatalogueSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use ZipArchive;

/** Small HTML5 games in ZIP files, and a folder for uploaded games that belongs to this test run only. */
trait GameFiles
{
    private string $gameFolder;

    protected function setUpGameFiles(): void
    {
        $this->gameFolder = storage_path('framework/testing/games-'.getmypid());
        config(['filesystems.disks.games.root' => $this->gameFolder.'/disk']);
        Storage::forgetDisk('games');
        File::ensureDirectoryExists($this->gameFolder.'/disk');
        $this->beforeApplicationDestroyed(fn () => File::deleteDirectory($this->gameFolder));
        $this->seed(CatalogueSeeder::class);
    }

    protected const GAME = ['index.html' => '<!doctype html><html><head><title>Dots</title></head><body><script src="js/game.js"></script></body></html>', 'js/game.js' => 'document.title="ok"', 'img/dot.png' => "\x89PNG\r\n\x1A\nrest"];

    /** @param array<string, string> $files */
    protected function zip(array $files = self::GAME, ?callable $change = null, string $name = 'dots.zip'): UploadedFile
    {
        $path = $this->gameFolder.'/'.uniqid('', true).'.zip';
        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::CREATE);

        foreach ($files as $file => $content) {
            str_ends_with($file, '/') ? $zip->addEmptyDir($file) : $zip->addFromString($file, $content);
        }

        $change && $change($zip);
        $zip->close();

        return new UploadedFile($path, $name, 'application/zip', null, true);
    }

    /** The same ZIP file with other bytes, for things that no ordinary program would write. */
    protected function patched(UploadedFile $zip, string $old, string $new): UploadedFile
    {
        file_put_contents($zip->getPathname(), str_replace($old, $new, file_get_contents($zip->getPathname()), $count));
        $this->assertGreaterThan(0, $count);

        return $zip;
    }

    protected function admin(RoleName $role = RoleName::SuperAdmin): Admin
    {
        return Admin::factory()->withRole($role)->create()->fresh();
    }

    protected function form(array $changes = []): array
    {
        return $changes + ['title' => 'Dots', 'category' => 'Puzzle', 'difficulty' => 'easy', 'duration' => '5-10', 'description' => 'Connect all the dots.', 'full_description' => '', 'controls' => 'Mouse or touch.', 'tags' => 'Calm, dots',
            'source' => 'upload', 'package' => $this->zip(), 'cover' => UploadedFile::fake()->image('cover.png', 960, 576)];
    }

    /** An uploaded game with a good first version. */
    protected function uploaded(string $title = 'Dots', bool $published = false): Game
    {
        $admin = $this->admin();
        $manager = app(GameManager::class);
        $game = $manager->create(['details' => ['title' => $title, 'category' => 'Puzzle', 'difficulty' => 'easy', 'duration' => '5 min', 'description' => 'Connect all the dots.', 'full_description' => null, 'controls' => 'Mouse.', 'tags' => 'calm'],
            'source' => GameSource::Upload, 'url' => null, 'embed_title' => null, 'pictures' => ['cover_path' => 'images/test.webp']], $admin);
        app(GameVersions::class)->upload($game, $this->zip(), $admin);
        $published && $manager->publish($game, $admin);

        return $game->fresh();
    }

    protected function folderOf(GameVersion $version): string
    {
        return Storage::disk('games')->path('packages/'.$version->folder);
    }

    /** @return string[] every stored game file, also temporary ones */
    protected function stored(): array
    {
        return array_values(array_filter(Storage::disk('games')->allFiles(), fn (string $file) => ! str_starts_with($file, 'images/')));
    }
}
