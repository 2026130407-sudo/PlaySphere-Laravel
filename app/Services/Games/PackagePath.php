<?php

namespace App\Services\Games;

/** The rules for every path inside a game package, used before unpacking and again before a file is sent to a browser. */
final class PackagePath
{
    /** Server programs, also in the middle of a name such as "picture.php.png". */
    private const SERVER = '/\.(php\d?|phps|phtml|pht|phar|asp|aspx|ashx|asmx|cer|jsp|jspx|jsf|cfm|cgi|fcgi|shtml|stm)(\.|$)/i';

    public const HIDDEN = 'is a hidden file or folder';

    private const PROGRAMS = ['exe', 'dll', 'com', 'bat', 'cmd', 'msi', 'msix', 'scr', 'pif', 'cpl', 'lnk', 'url', 'hta', 'vbs', 'vbe', 'wsf', 'wsh', 'jse', 'ps1', 'psm1',
        'reg', 'inf', 'sys', 'sh', 'bash', 'py', 'pyc', 'pl', 'rb', 'jar', 'war', 'class', 'apk', 'ipa', 'app', 'dmg', 'pkg', 'deb', 'rpm', 'so', 'dylib', 'elf', 'swf'];

    private const ARCHIVES = ['zip', 'rar', '7z', 'tar', 'gz', 'tgz', 'bz2', 'xz', 'br', 'iso', 'cab'];

    /** Why this path is dangerous on any system, or null. */
    public static function danger(string $path): ?string
    {
        $parts = explode('/', $path);

        return match (true) {
            $path === '' => 'has no name',
            str_contains($path, "\0") => 'contains a null byte',
            ! mb_check_encoding($path, 'UTF-8') => 'contains characters that cannot be read; pack the game again with UTF-8 names',
            preg_match('/[\x00-\x1F\x7F]/', $path) === 1 => 'contains control characters',
            str_contains($path, '\\') => 'uses "\\" in its path',
            str_starts_with($path, '/') => 'is an absolute path',
            preg_match('/^[A-Za-z]:/', $path) === 1 => 'is a path of a Windows drive',
            in_array('..', $parts, true) => 'tries to leave its folder ("..")',
            in_array('.', $parts, true) || in_array('', $parts, true) => 'has an empty part in its path',
            mb_strlen($path) > config('games.package.max_path') => 'has a path that is too long',
            preg_match('/[:*?"<>|%#]/', $path) === 1 => 'contains one of the characters : * ? " < > | % #',
            array_filter($parts, fn (string $part) => preg_match('/[. ]$|^ |^(con|prn|aux|nul|com\d|lpt\d)(\.|$)/i', $part) === 1) !== [] => 'has a name that Windows does not allow',
            array_filter($parts, fn (string $part) => $part[0] === '.') !== [] => self::HIDDEN,
            default => null,
        };
    }

    /** Why a file with this name is not stored, or null. */
    public static function badType(string $path): ?string
    {
        $name = strtolower(basename($path));
        $ending = pathinfo($name, PATHINFO_EXTENSION);

        return match (true) {
            preg_match(self::SERVER, $name) === 1 => 'is a program for a web server',
            in_array($ending, self::PROGRAMS, true) => 'is a program',
            in_array($ending, self::ARCHIVES, true) => 'is another archive; put the unpacked files into the ZIP file',
            self::contentType($path) === null => $ending === '' ? 'has no file type' : 'has the type .'.$ending.', which is not allowed',
            default => null,
        };
    }

    public static function contentType(string $path): ?string
    {
        $name = strtolower(basename($path));

        return in_array($name, config('games.package.plain_names'), true)
            ? 'text/plain; charset=utf-8'
            : config('games.package.types')[pathinfo($name, PATHINFO_EXTENSION)] ?? null;
    }

    /** Files that macOS and Windows add by themselves. */
    public static function isLeftover(string $path): bool
    {
        return str_starts_with($path, '__MACOSX/') || in_array(strtolower(basename($path)), config('games.package.ignored'), true);
    }

    /** Two paths with the same key would be the same file on Windows. */
    public static function key(string $path): string
    {
        return mb_strtolower(class_exists(\Normalizer::class) ? (\Normalizer::normalize($path) ?: $path) : $path);
    }
}
