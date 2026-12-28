<?php

namespace App\Services;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

/** Makes the web name of a record, for example "Better Sleep" becomes "better-sleep". */
class SlugGenerator
{
    /** @param Builder $existing every record that may already use the slug, including deleted ones */
    public function unique(Builder $existing, string $text, string $fallback, int $maxLength): string
    {
        // a few characters stay free for the number at the end
        $base = Str::slug(Str::limit(Str::slug($text), $maxLength - 6, '')) ?: $fallback;
        $slug = $base;

        for ($number = 2; $existing->clone()->where('slug', $slug)->exists(); $number++) {
            $slug = $base.'-'.$number;
        }

        return $slug;
    }
}
