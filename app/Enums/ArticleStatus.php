<?php

namespace App\Enums;

use App\Models\Admin;

/** Draft → Pending → Published, or Pending → Returned → Pending. Only App\Services\ArticleWorkflow changes it. */
enum ArticleStatus: string
{
    case Draft = 'draft';
    case Pending = 'pending';
    case Returned = 'returned';
    case Published = 'published';

    public function label(): string
    {
        return ucfirst($this->value);
    }

    /** Colour of the badge. */
    public function badge(): string
    {
        return match ($this) {
            self::Draft => 'text-bg-secondary',
            self::Pending => 'text-bg-warning',
            self::Returned => 'text-bg-danger',
            self::Published => 'text-bg-success',
        };
    }

    /** The author can work on the article. */
    public function isEditable(): bool
    {
        return $this === self::Draft || $this === self::Returned;
    }

    /** The statuses this administrator can meet. Whoever cannot write articles never sees drafts. */
    public static function casesFor(Admin $admin): array
    {
        return array_values(array_filter(self::cases(), fn (self $status) => $status !== self::Draft || $admin->can('write-articles')));
    }
}
