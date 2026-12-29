<?php

namespace App\Services\Games;

use App\Exceptions\PackageRefused;
use Illuminate\Support\Number;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use ZipArchive;

/** Checks the list of files in a ZIP file before anything is unpacked. What is inside the files is checked by PackageStore. */
class PackageCheck
{
    /** A small ZIP file may be packed very well; from this size on it is suspicious. */
    private const RATIO_FROM = 5 * 1024 * 1024;

    public function __construct(private ZipDirectory $directory) {}

    /** What this server really accepts: PHP can allow less than config/games.php. */
    public static function maxBytes(): int
    {
        return (int) min(config('games.package.max_zip_bytes'), UploadedFile::getMaxFilesize());
    }

    public function inspect(string $file): PackageReport
    {
        $limits = config('games.package');

        if (filesize($file) > $limits['max_zip_bytes']) {
            throw new PackageRefused('The ZIP file is larger than '.Number::fileSize($limits['max_zip_bytes']).'.');
        }

        $entries = $this->directory->read($file);
        $this->agrees($file, $entries);
        $this->refuseUnsafe($entries);

        $files = [];

        foreach ($entries as $index => $entry) {
            if (! $entry['folder'] && ! PackagePath::isLeftover($entry['name'])) {
                $files[$index] = $entry;
            }
        }

        $this->refuseTooMuch($files, filesize($file));
        $this->refuseTwins($files);
        $entry = $this->entry(array_column($files, 'name'));
        $root = substr($entry, 0, -strlen('index.html'));
        $types = [];

        foreach ($files as $item) {
            $type = strtolower(pathinfo($item['name'], PATHINFO_EXTENSION)) ?: 'text';
            $types[$type] = ($types[$type] ?? 0) + 1;
        }

        arsort($types);

        return new PackageReport(
            array_map(fn (int $index, array $item) => ['index' => $index, 'path' => substr($item['name'], strlen($root)), 'bytes' => $item['bytes'], 'crc' => $item['crc']], array_keys($files), $files),
            array_sum(array_column($files, 'bytes')), $entry, $types,
        );
    }

    /** PHP must see the same files as this check, otherwise something else would be unpacked than was checked. */
    private function agrees(string $file, array $entries): void
    {
        $zip = new ZipArchive;
        $same = $zip->open($file, ZipArchive::RDONLY) === true && $zip->numFiles === count($entries);

        for ($i = 0; $same && $i < count($entries); $i++) {
            $stat = $zip->statIndex($i, ZipArchive::FL_ENC_RAW);
            // a name with a null byte is cut by PHP; refuseUnsafe() names that problem
            $same = $stat && $stat['size'] === $entries[$i]['bytes'] && ($stat['name'] === $entries[$i]['name'] || str_contains($entries[$i]['name'], "\0"));
        }

        if (! $same) {
            throw new PackageRefused('This ZIP file is damaged or was changed. Pack the game again and try once more.');
        }
    }

    private function refuseUnsafe(array $entries): void
    {
        $problems = [];

        foreach ($entries as $entry) {
            $path = $entry['folder'] ? substr($entry['name'], 0, -1) : $entry['name'];
            $leftover = PackagePath::isLeftover($entry['name']);
            $danger = PackagePath::danger($path);
            // the leftovers of macOS are hidden files too, but they are never stored
            $danger = $leftover && $danger === PackagePath::HIDDEN ? null : $danger;

            $problem = $danger ?? match (true) {
                $entry['kind'] === 'link' => 'is a link to another file',
                $entry['kind'] === 'special' || ($entry['kind'] === 'folder' && ! $entry['folder']) => 'is not an ordinary file',
                $entry['encrypted'] => 'is protected with a password',
                ! in_array($entry['method'], [ZipArchive::CM_STORE, ZipArchive::CM_DEFLATE], true) => 'is packed in a way that is not supported; use an ordinary ZIP file',
                $entry['folder'] || $leftover => null,
                default => PackagePath::badType($path),
            };

            if ($problem) {
                $problems[] = '“'.self::shown($entry['name']).'” '.$problem.'.';
            }
        }

        if ($problems) {
            throw new PackageRefused(...$problems);
        }
    }

    private function refuseTooMuch(array $files, int $zipBytes): void
    {
        $limits = config('games.package');
        $bytes = array_sum(array_column($files, 'bytes'));
        $depth = max([0, ...array_map(fn (array $file) => substr_count($file['name'], '/'), $files)]);
        $problems = array_keys(array_filter([
            'The ZIP file has '.number_format(count($files)).' files. At most '.number_format($limits['max_files']).' are allowed.' => count($files) > $limits['max_files'],
            'The unpacked game would need '.Number::fileSize($bytes).'. At most '.Number::fileSize($limits['max_unpacked_bytes']).' are allowed.' => $bytes > $limits['max_unpacked_bytes'],
            "The folders are $depth levels deep. At most {$limits['max_depth']} are allowed." => $depth > $limits['max_depth'],
            'The files would grow more than '.$limits['max_ratio'].' times when they are unpacked. That is a sign of a “ZIP bomb”.' => $bytes > self::RATIO_FROM && $bytes > $limits['max_ratio'] * $zipBytes,
        ]));

        if ($problems) {
            throw new PackageRefused(...$problems);
        }
    }

    /** Two entries for one place, or a file and a folder with the same name. */
    private function refuseTwins(array $files): void
    {
        $seen = $folders = $problems = [];

        foreach ($files as $file) {
            $key = PackagePath::key($file['name']);

            if (isset($seen[$key])) {
                $problems[] = '“'.self::shown($file['name']).'” is in the ZIP file twice (capital and small letters count as the same).';
            }

            $seen[$key] = $file['name'];

            for ($folder = dirname($key); $folder !== '.'; $folder = dirname($folder)) {
                $folders[$folder] = true;
            }
        }

        foreach (array_intersect_key($seen, $folders) as $name) {
            $problems[] = '“'.self::shown($name).'” is a file and a folder at the same time.';
        }

        if ($problems) {
            throw new PackageRefused(...$problems);
        }
    }

    /** index.html at the top, or in the one folder that contains everything. */
    private function entry(array $names): string
    {
        if (in_array('index.html', $names, true)) {
            return 'index.html';
        }

        $tops = array_unique(array_map(fn (string $name) => strstr($name, '/', true) ?: '', $names));

        if (count($tops) === 1 && in_array(($only = reset($tops)).'/index.html', $names, true)) {
            return $only.'/index.html';
        }

        $pages = array_values(array_filter($names, fn (string $name) => strtolower(basename($name)) === 'index.html'));

        throw new PackageRefused(match (true) {
            ! $names => 'This ZIP file is empty.',
            count($pages) > 1 => 'It is not clear which page starts the game: “'.implode('”, “', array_slice(array_map(self::shown(...), $pages), 0, 5)).'”. Put one index.html at the top of the ZIP file.',
            $pages !== [] => '“'.self::shown($pages[0]).'” is not at the top of the ZIP file. Put index.html (small letters) at the top, or put everything into one folder.',
            default => 'There is no index.html. The game must start with a page of this name at the top of the ZIP file.',
        });
    }

    /** A name from the ZIP file, safe and short enough for a message. */
    private static function shown(string $name): string
    {
        return mb_strimwidth(preg_replace('/[^\P{C}]/u', '?', mb_scrub($name, 'UTF-8')), 0, 90, '…', 'UTF-8');
    }
}
