<?php

namespace App\Support;

/** Makes text and numbers from a browser safe to store. Escaping for HTML happens where they are shown. */
final class Clean
{
    /** Without control or invisible formatting characters, cut to $max characters. */
    public static function text(mixed $value, int $max, bool $lines = false): string
    {
        if (! is_string($value) || ! mb_check_encoding($value, 'UTF-8')) {
            return '';
        }

        $value = str_replace("\r\n", "\n", $value);
        $value = preg_replace($lines ? '/[^\P{C}\n\t\x{200D}]/u' : '/[^\P{C}\x{200D}]/u', '', $value) ?? '';

        return mb_substr(trim($value), 0, $max);
    }

    /** A whole number between $min and $max, or $otherwise when it is not a number. */
    public static function int(mixed $value, int $min, int $max, int $otherwise): int
    {
        return is_numeric($value) && is_finite((float) $value) ? (int) max($min, min($max, round((float) $value))) : $otherwise;
    }
}
