<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Database\Query\Builder;
use Illuminate\Http\Request;

/** "From" and "to" filters. Days begin and end at midnight in Malaysia, the database stores UTC. */
class DayRange
{
    /** A date from the address such as 2026-12-28, or '' when it is not a real date. */
    public static function day(Request $request, string $key): string
    {
        $value = $request->query($key);

        return is_string($value) && preg_match('/^(20\d\d)-(\d\d)-(\d\d)$/', $value, $part)
            && checkdate((int) $part[2], (int) $part[3], (int) $part[1]) ? $value : '';
    }

    public static function apply(Builder $query, string $column, string $from, string $to): void
    {
        $zone = config('app.display_timezone');

        $query->when($from, fn (Builder $q) => $q->where($column, '>=', CarbonImmutable::parse($from, $zone)->utc()))
            ->when($to, fn (Builder $q) => $q->where($column, '<', CarbonImmutable::parse($to, $zone)->addDay()->utc()));
    }
}
