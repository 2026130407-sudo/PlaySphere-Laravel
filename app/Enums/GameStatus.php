<?php

namespace App\Enums;

/** The status of a game. Players only see published games. Changed only by App\Services\Games\GameManager. */
enum GameStatus: string
{
    case Draft = 'draft';
    case Validating = 'validating';
    case Ready = 'ready';
    case Failed = 'failed';
    case Published = 'published';
    case Unpublished = 'unpublished';
    case Archived = 'archived';

    public function label(): string
    {
        return match ($this) {
            self::Ready => 'Ready for preview',
            self::Failed => 'Validation failed',
            default => ucfirst($this->value),
        };
    }

    /** Colours of the label, all with enough contrast. */
    public function badge(): string
    {
        return match ($this) {
            self::Published => 'text-bg-success',
            self::Failed => 'text-bg-danger',
            self::Ready => 'text-bg-primary',
            self::Validating => 'text-bg-warning',
            self::Archived => 'text-bg-dark',
            self::Draft, self::Unpublished => 'text-bg-secondary',
        };
    }

    public function isPublishable(): bool
    {
        return in_array($this, [self::Draft, self::Ready, self::Unpublished], true);
    }
}
