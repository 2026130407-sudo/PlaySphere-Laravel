<?php

namespace App\Services\Games;

use App\Exceptions\PackageRefused;

/**
 * Reads the list of contents of a ZIP file directly. PHP's own ZIP functions cut names at a null byte and do not show
 * everything, so the raw list is checked first.
 */
class ZipDirectory
{
    private const END = "PK\x05\x06";

    private const END_BYTES = 22;

    private const ENTRY_BYTES = 46;

    /** @return list<array{name: string, bytes: int, packed: int, crc: int, folder: bool, kind: string, encrypted: bool, method: int}> */
    public function read(string $file): array
    {
        $size = filesize($file);
        $handle = fopen($file, 'rb');

        try {
            if ($size < self::END_BYTES || ! in_array(fread($handle, 4), ["PK\x03\x04", self::END], true)) {
                throw new PackageRefused('This file is not a ZIP file.');
            }

            $tailBytes = min($size, self::END_BYTES + 0xFFFF);
            fseek($handle, $size - $tailBytes);
            $tail = stream_get_contents($handle, $tailBytes);
            $at = strrpos($tail, self::END);

            if ($at === false || strlen($tail) - $at < self::END_BYTES) {
                throw $this->damaged();
            }

            $end = unpack('vdisk/vstart/vhere/vcount/Vbytes/Voffset/vcomment', substr($tail, $at + 4, 18));

            if ($end['count'] === 0xFFFF || $end['offset'] === 0xFFFFFFFF) {
                throw new PackageRefused('This ZIP file is too large (ZIP64).');
            }

            $listEnd = $size - $tailBytes + $at;

            // more than one part, or data before or after the archive
            if ($end['disk'] || $end['start'] || $end['here'] !== $end['count'] || $listEnd !== $end['offset'] + $end['bytes'] || $at + self::END_BYTES + $end['comment'] !== strlen($tail)) {
                throw $this->damaged();
            }

            if ($end['count'] === 0) {
                throw new PackageRefused('This ZIP file is empty.');
            }

            // before anything is read: a name needs at most a few hundred bytes
            if ($end['count'] > 2 * config('games.package.max_files') + 100 || $end['bytes'] > 8 * 1024 * 1024) {
                throw new PackageRefused('This ZIP file has too many files. At most '.number_format(config('games.package.max_files')).' are allowed.');
            }

            fseek($handle, $end['offset']);

            return $this->entries(stream_get_contents($handle, $end['bytes']), $end['count']);
        } finally {
            fclose($handle);
        }
    }

    private function entries(string $list, int $count): array
    {
        $entries = [];

        for ($at = 0; $at < strlen($list);) {
            if (substr($list, $at, 4) !== "PK\x01\x02" || strlen($list) - $at < self::ENTRY_BYTES) {
                throw $this->damaged();
            }

            $e = unpack('vmade/vneed/vflags/vmethod/vtime/vdate/Vcrc/Vpacked/Vbytes/vname/vextra/vcomment/vdisk/vinner/Vouter/Voffset', substr($list, $at + 4, self::ENTRY_BYTES - 4));
            $name = substr($list, $at + self::ENTRY_BYTES, $e['name']);
            $at += self::ENTRY_BYTES + $e['name'] + $e['extra'] + $e['comment'];

            if (strlen($name) !== $e['name'] || $at > strlen($list)) {
                throw $this->damaged();
            }

            if ($e['bytes'] === 0xFFFFFFFF || $e['packed'] === 0xFFFFFFFF) {
                throw new PackageRefused('This ZIP file is too large (ZIP64).');
            }

            $entries[] = [
                'name' => $name, 'bytes' => $e['bytes'], 'packed' => $e['packed'], 'crc' => $e['crc'], 'method' => $e['method'],
                'folder' => str_ends_with($name, '/'), 'encrypted' => (bool) ($e['flags'] & 1),
                // Unix programs note what kind of file it was
                'kind' => match (($e['outer'] >> 16) & 0xF000) {
                    0, 0x8000 => 'file', 0x4000 => 'folder', 0xA000 => 'link', default => 'special'
                },
            ];
        }

        return count($entries) === $count ? $entries : throw $this->damaged();
    }

    private function damaged(): PackageRefused
    {
        return new PackageRefused('This ZIP file is damaged or was changed. Pack the game again and try once more.');
    }
}
