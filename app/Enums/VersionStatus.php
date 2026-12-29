<?php

namespace App\Enums;

/** The result of checking one uploaded ZIP file. */
enum VersionStatus: string
{
    case Validating = 'validating';
    case Ready = 'ready';
    case Failed = 'failed';
    case Removed = 'removed';

    public function label(): string
    {
        return match ($this) {
            self::Validating => 'Validating',
            self::Ready => 'Validated',
            self::Failed => 'Refused',
            self::Removed => 'Files deleted',
        };
    }

    public function badge(): string
    {
        return match ($this) {
            self::Validating => 'text-bg-warning',
            self::Ready => 'text-bg-success',
            self::Failed => 'text-bg-danger',
            self::Removed => 'text-bg-secondary',
        };
    }
}
