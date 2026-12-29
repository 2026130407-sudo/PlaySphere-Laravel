<?php

namespace App\Enums;

/** Where a game comes from. This decides how it is opened and how far it is trusted. */
enum GameSource: string
{
    case Builtin = 'builtin';
    case Upload = 'upload';
    case External = 'external';

    public function label(): string
    {
        return match ($this) {
            self::Builtin => 'Built-in',
            self::Upload => 'Uploaded',
            self::External => 'External',
        };
    }
}
