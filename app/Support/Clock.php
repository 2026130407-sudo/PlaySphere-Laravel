<?php

namespace App\Support;

use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Date;

/** One place for times: moments are stored in UTC with milliseconds, a "day" is always a day in Malaysia. */
final class Clock
{
    public const FORMAT = 'Y-m-d H:i:s.v';

    public static function stamp(?CarbonInterface $at = null): string
    {
        return ($at ?? now())->copy()->utc()->format(self::FORMAT);
    }

    public static function today(): string
    {
        return self::day(now());
    }

    public static function day(CarbonInterface $at): string
    {
        return $at->copy()->setTimezone(config('playsphere.timezone'))->format('Y-m-d');
    }

    public static function fromSeconds(float $seconds): CarbonInterface
    {
        return Date::createFromTimestampMs((int) round($seconds * 1000), 'UTC');
    }

    public static function isDay(mixed $day): bool
    {
        return is_string($day) && preg_match('/^(\d{4})-(\d\d)-(\d\d)$/D', $day, $m) && checkdate((int) $m[2], (int) $m[3], (int) $m[1]);
    }

    /** SQL for a column as milliseconds since 1970, which is what the browser uses. $column is never user input. */
    public static function ms(string $column, string $as = 'ts'): string
    {
        return "CAST(UNIX_TIMESTAMP($column) * 1000 AS UNSIGNED) AS $as";
    }
}
