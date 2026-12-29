<?php

namespace App\Services\Games;

use App\Models\GameProvider;

/**
 * The address of an external game. Only https and only the exact host name of an approved website. PlaySphere never opens the
 * address itself; only the browser does, inside a closed frame.
 */
class GameAddress
{
    /** @return array{0: ?GameProvider, 1: ?string} the approved website, or what is wrong */
    public static function check(string $url): array
    {
        $part = parse_url($url);
        $host = strtolower($part['host'] ?? '');

        $problem = match (true) {
            strlen($url) > 500 => 'The address is longer than 500 characters.',
            preg_match('/[\x00-\x20\x7F<>"\'\\\\^`{|}]/', $url) === 1 || ! filter_var($url, FILTER_VALIDATE_URL) || ! $part => 'This is not a complete web address.',
            strtolower($part['scheme'] ?? '') !== 'https' => 'The address must start with https://.',
            isset($part['user']) || isset($part['pass']) || str_contains(explode('/', substr($url, 8))[0], '@') => 'The address may not contain a user name or password.',
            isset($part['port']) && $part['port'] !== 443 => 'The address may not contain a port number.',
            ! self::isPublicDomain($host) => 'The address must use the name of a public website.',
            default => null,
        };

        if ($problem) {
            return [null, $problem];
        }

        $provider = GameProvider::where('domain', $host)->where('is_active', true)->first();

        return $provider ? [$provider, null] : [null, "“{$host}” is not an approved website. A Super Admin can add it under Approved websites."];
    }

    /** A name such as games.example.com. No numbers, no names of this computer or of an internal network, not PlaySphere itself. */
    public static function isPublicDomain(string $host): bool
    {
        return strlen($host) <= 190
            && preg_match('/^(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z][a-z0-9-]{0,61}[a-z0-9]$/D', $host) === 1
            && preg_match('/(^|\.)(localhost|local|localdomain|internal|intranet|lan|home|corp|private|test|example|invalid|onion|arpa)$/D', $host) !== 1
            && ! in_array($host, [strtolower((string) parse_url(config('app.url'), PHP_URL_HOST)), strtolower(request()->getHost())], true);
    }
}
