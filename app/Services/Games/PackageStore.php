<?php

namespace App\Services\Games;

use App\Exceptions\PackageRefused;
use App\Models\GameVersion;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use ZipArchive;

/**
 * The files of uploaded games, outside the public folder. Every version has its own folder that is never written to again.
 * A game is unpacked in a temporary folder and only moved to its place when every file was good.
 */
class PackageStore
{
    private const PACKAGES = 'packages';

    private const TEMPORARY = 'temporary';

    private const CHUNK = 262144;

    /** The first bytes that a file of this type must have. */
    private const STARTS = [
        'picture' => "/^(\x89PNG\r\n\x1A\n|\xFF\xD8\xFF|GIF8[79]a|RIFF....WEBP|....ftyp)/s",
        'wasm' => "/^\0asm/",
        'woff' => '/^wOF[F2]/',
        'ogg' => '/^OggS/',
        'wav' => '/^RIFF....WAVE/s',
    ];

    private const KIND = ['png' => 'picture', 'jpg' => 'picture', 'jpeg' => 'picture', 'gif' => 'picture', 'webp' => 'picture', 'avif' => 'picture',
        'wasm' => 'wasm', 'woff' => 'woff', 'woff2' => 'woff', 'ogg' => 'ogg', 'oga' => 'ogg', 'ogv' => 'ogg', 'wav' => 'wav'];

    /** Windows, Linux and macOS programs, and scripts for a command line. */
    private const PROGRAM = "/^(MZ.{58,}|\x7FELF|\xFE\xED\xFA[\xCE\xCF]|[\xCE\xCF]\xFA\xED\xFE|\xCA\xFE\xBA\xBE|#!)/s";

    /** @return array{folder: string, notes: string[]} */
    public function unpack(string $zipFile, PackageReport $report, string $game, int $number): array
    {
        $root = $this->root();
        $free = @disk_free_space($this->ensure($root));

        if ($free !== false && $free < $report->bytes + 100 * 1024 * 1024) {
            throw new PackageRefused('There is not enough free space on this computer to unpack the game.');
        }

        $temporary = $this->ensure($root.'/'.self::TEMPORARY).'/'.Str::lower(Str::random(24));
        $zip = new ZipArchive;

        try {
            mkdir($temporary);

            if ($zip->open($zipFile, ZipArchive::RDONLY) !== true) {
                throw new PackageRefused('This ZIP file is damaged.');
            }

            foreach ($report->files as $file) {
                $this->unpackFile($zip, $file, $temporary);
            }

            $notes = $this->notes(file_get_contents($temporary.'/index.html'));
            $folder = $game.'/'.$number.'-'.Str::lower(Str::random(16));
            $target = $root.'/'.self::PACKAGES.'/'.$folder;
            $this->ensure(dirname($target));
            $this->move($temporary, $target);

            return ['folder' => $folder, 'notes' => $notes];
        } finally {
            @$zip->close();
            File::deleteDirectory($temporary);
        }
    }

    /** The full path of one file of a version, or null. Nothing outside the folder of the version can be reached. */
    public function file(GameVersion $version, string $path): ?string
    {
        if (! $version->folder || PackagePath::danger($path) || PackagePath::badType($path)) {
            return null;
        }

        $root = realpath($this->root().'/'.self::PACKAGES.'/'.$version->folder);
        $file = $root ? realpath($root.'/'.$path) : false;

        return $file && str_starts_with($file, $root.DIRECTORY_SEPARATOR) && is_file($file) ? $file : null;
    }

    public function isComplete(GameVersion $version): bool
    {
        return $this->file($version, 'index.html') !== null;
    }

    public function delete(GameVersion $version): void
    {
        if (is_string($version->folder) && preg_match('#^[a-z0-9-]+/\d+-[a-z0-9]{16}$#D', $version->folder)) {
            File::deleteDirectory($this->root().'/'.self::PACKAGES.'/'.$version->folder);
        }
    }

    /** Removes what an interrupted upload left behind. */
    public function clean(int $minutes): void
    {
        foreach (glob($this->root().'/'.self::TEMPORARY.'/*', GLOB_ONLYDIR) ?: [] as $folder) {
            if (filemtime($folder) < time() - $minutes * 60) {
                File::deleteDirectory($folder);
            }
        }
    }

    private function unpackFile(ZipArchive $zip, array $file, string $root): void
    {
        $name = '“'.mb_strimwidth($file['path'], 0, 90, '…', 'UTF-8').'”';
        $target = $root.'/'.$file['path'];
        $folder = $this->ensure(dirname($target));

        // the path was checked already; this looks where it really leads on this computer
        if (! str_starts_with(realpath($folder).DIRECTORY_SEPARATOR, realpath($root).DIRECTORY_SEPARATOR)) {
            throw new PackageRefused("$name would be stored outside its folder.");
        }

        $from = $zip->getStreamIndex($file['index']);
        $to = $from ? fopen($target, 'xb') : false; // x: never writes over a file

        if (! $from || ! $to) {
            throw new PackageRefused("$name could not be unpacked.");
        }

        [$bytes, $hash, $end] = [0, hash_init('crc32b'), ''];

        try {
            while (! feof($from)) {
                $chunk = @fread($from, self::CHUNK);

                if ($chunk === false) {
                    break;
                }

                // counted while unpacking: the size in the list of the ZIP file is only a claim
                if (($bytes += strlen($chunk)) > $file['bytes']) {
                    throw new PackageRefused("$name is larger than the ZIP file says.");
                }

                if ($end === '') {
                    $this->refuseStart($file['path'], $chunk, $name);
                }

                if (stripos($end.$chunk, '<?php') !== false) {
                    throw new PackageRefused("$name contains PHP code.");
                }

                $end = substr($chunk, -4);
                hash_update($hash, $chunk);

                if (fwrite($to, $chunk) !== strlen($chunk)) {
                    throw new RuntimeException('A file of an uploaded game could not be written.');
                }
            }
        } finally {
            fclose($from);
            fclose($to);
        }

        if ($bytes !== $file['bytes'] || hexdec(hash_final($hash)) !== $file['crc']) {
            throw new PackageRefused("$name is damaged. Pack the game again and try once more.");
        }
    }

    /** The name says what a file should be, the first bytes say what it is. */
    private function refuseStart(string $path, string $chunk, string $name): void
    {
        if (preg_match(self::PROGRAM, $chunk)) {
            throw new PackageRefused("$name is a program with a false name.");
        }

        $kind = self::KIND[strtolower(pathinfo($path, PATHINFO_EXTENSION))] ?? null;

        if ($kind && $chunk !== '' && ! preg_match(self::STARTS[$kind], $chunk)) {
            throw new PackageRefused("$name is not a real .".strtolower(pathinfo($path, PATHINFO_EXTENSION)).' file.');
        }
    }

    /** Things that are allowed but often stop a game from working here. */
    private function notes(string $html): array
    {
        return array_keys(array_filter([
            'index.html loads files from the internet. Uploaded games have no internet access, so put these files into the ZIP file.' => preg_match('#<(?:script|link|img|audio|video|source)\b[^>]*\b(?:src|href)\s*=\s*["\']?(?:https?:)?//#i', $html) === 1,
            'index.html uses addresses that start with “/”. They do not work here; use relative addresses such as “js/game.js”.' => preg_match('#<(?:script|link|img|audio|video|source)\b[^>]*\b(?:src|href)\s*=\s*["\']?/(?!/)#i', $html) === 1,
        ]));
    }

    /** Antivirus programs on Windows can hold a new folder for a moment. */
    private function move(string $from, string $to): void
    {
        for ($try = 1; ! @rename($from, $to); $try++) {
            if ($try === 10) {
                throw new RuntimeException('The folder of an uploaded game could not be moved to its place.');
            }

            usleep(200000);
        }
    }

    private function ensure(string $folder): string
    {
        File::ensureDirectoryExists($folder);

        return $folder;
    }

    private function root(): string
    {
        return rtrim(Storage::disk('games')->path(''), '/\\');
    }
}
