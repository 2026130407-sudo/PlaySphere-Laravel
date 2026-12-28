<?php

namespace App\Services\Player;

use RuntimeException;

/**
 * Reads the rows of a mysqldump file as data. Nothing in the file is ever run as SQL, so a wrong or changed file
 * cannot do anything to a database. Only the simple form that mysqldump writes is understood.
 */
class SqlDump
{
    /** @return array<string, list<array<string, string|null>>> table => rows, each column => value */
    public static function rows(string $sql, array $tables): array
    {
        $rows = array_fill_keys($tables, []);
        preg_match_all('/^CREATE TABLE `(\w+)` \(\R(.*?)^\)/ms', $sql, $created, PREG_SET_ORDER);
        $columns = [];

        foreach ($created as [, $table, $body]) {
            preg_match_all('/^  `(\w+)`/m', $body, $names);
            $columns[$table] = $names[1];
        }

        foreach ($tables as $table) {
            if (! isset($columns[$table])) {
                throw new RuntimeException("The table \"$table\" is not in this file. Is it a backup of the PlaySphere player database?");
            }
        }

        preg_match_all('/^INSERT INTO `(\w+)`(?: \(([^)]*)\))? VALUES /m', $sql, $inserts, PREG_SET_ORDER | PREG_OFFSET_CAPTURE);

        foreach ($inserts as $insert) {
            $table = $insert[1][0];

            if (! isset($rows[$table])) {
                continue;
            }

            $names = ($insert[2][0] ?? '') !== '' ? preg_split('/[`,\s]+/', $insert[2][0], -1, PREG_SPLIT_NO_EMPTY) : $columns[$table];

            foreach (self::tuples($sql, $insert[0][1] + strlen($insert[0][0])) as $values) {
                if (count($values) !== count($names)) {
                    throw new RuntimeException("A row of the table \"$table\" does not have the expected number of values.");
                }
                $rows[$table][] = array_combine($names, $values);
            }
        }

        return $rows;
    }

    /** (1,'text',NULL),(…); starting at $at */
    private static function tuples(string $sql, int $at): iterable
    {
        do {
            $values = [];
            self::take($sql, $at, '/\G\s*\(/A');

            do {
                [$whole, $text] = self::take($sql, $at, "/\\G(?:_binary )?(?:'((?:[^'\\\\]++|\\\\.|'')*+)'|NULL|-?[0-9][0-9.eE+-]*)/As") + [1 => null];
                $values[] = $text !== null ? self::unescape($text) : ($whole === 'NULL' ? null : $whole);
                [$mark] = self::take($sql, $at, '/\G[,)]/A');
            } while ($mark === ',');

            yield $values;
            [$mark] = self::take($sql, $at, '/\G[,;]/A');
        } while ($mark === ',');
    }

    private static function take(string $sql, int &$at, string $pattern): array
    {
        if (! preg_match($pattern, $sql, $found, 0, $at)) {
            throw new RuntimeException("The file could not be read near position $at.");
        }
        $at += strlen($found[0]);

        return $found;
    }

    private static function unescape(string $text): string
    {
        $special = ['0' => "\0", 'n' => "\n", 'r' => "\r", 't' => "\t", 'b' => "\x08", 'Z' => "\x1a"];

        return preg_replace_callback("/\\\\(.)|''/s", fn (array $m) => isset($m[1]) ? ($special[$m[1]] ?? $m[1]) : "'", $text);
    }
}
