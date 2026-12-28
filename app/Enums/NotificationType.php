<?php

namespace App\Enums;

enum NotificationType: string
{
    case SubmissionReceived = 'submission_received';
    case ReviewNeeded = 'review_needed';
    case Returned = 'returned';
    case Approved = 'approved';
    case Unpublished = 'unpublished';

    public function icon(): string
    {
        return match ($this) {
            self::SubmissionReceived => 'send-check',
            self::ReviewNeeded => 'inbox',
            self::Returned => 'arrow-return-left',
            self::Approved => 'check-circle',
            self::Unpublished => 'eye-slash',
        };
    }
}
