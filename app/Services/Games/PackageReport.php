<?php

namespace App\Services\Games;

/** What the check found out about a good ZIP file, and which files will be unpacked. */
final readonly class PackageReport
{
    /**
     * @param  list<array{index: int, path: string, bytes: int, crc: int}>  $files  paths as they will be stored; the start page is always "index.html"
     * @param  string  $entry  where index.html is in the ZIP file
     */
    public function __construct(public array $files, public int $bytes, public string $entry, public array $types) {}
}
