<?php

namespace App\Enums;

/** One step in the history of an article. */
enum SubmissionAction: string
{
    case Submitted = 'submitted';
    case Resubmitted = 'resubmitted';
    case Returned = 'returned';
    case Approved = 'approved';
    case Unpublished = 'unpublished';

    public const SUBMISSIONS = [self::Submitted, self::Resubmitted];

    public const REVIEWS = [self::Approved, self::Returned];

    public function label(): string
    {
        return match ($this) {
            self::Submitted => 'Submitted for review',
            self::Resubmitted => 'Submitted again',
            self::Returned => 'Returned for revision',
            self::Approved => 'Approved and published',
            self::Unpublished => 'Moved back to draft',
        };
    }
}
