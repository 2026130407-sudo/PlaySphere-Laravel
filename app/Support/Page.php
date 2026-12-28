<?php

namespace App\Support;

/** Address of a script or style with its time of change, so browsers fetch a new copy after an update. */
final class Page
{
    public static function file(string $path): string
    {
        return asset($path).'?v='.(@filemtime(public_path($path)) ?: 0);
    }

    /** Path of the site with a slash at the end: "/" or, in a subfolder, "/folder/". */
    public static function base(): string
    {
        return rtrim((string) parse_url(url('/'), PHP_URL_PATH), '/').'/';
    }
}
