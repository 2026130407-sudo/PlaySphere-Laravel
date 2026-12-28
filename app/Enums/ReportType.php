<?php

namespace App\Enums;

enum ReportType: string
{
    case Summary = 'summary';
    case Categories = 'categories';
    case Submissions = 'submissions';
    case Reviews = 'reviews';

    public function label(): string
    {
        return match ($this) {
            self::Summary => 'Article Summary Report',
            self::Categories => 'Category Report',
            self::Submissions => 'Submission Report',
            self::Reviews => 'Review Activity Report',
        };
    }

    /** What the "from" and "to" dates mean in this report. */
    public function dateMeaning(): string
    {
        return match ($this) {
            self::Summary, self::Categories => 'the article was created',
            self::Submissions => 'the article was submitted',
            self::Reviews => 'the article was reviewed',
        };
    }
}
