<?php

namespace App\Enums;

/** The three administrator roles and the one place that says what each may do. */
enum RoleName: string
{
    case SuperAdmin = 'Super Admin';
    case Admin = 'Admin';
    case Moderator = 'Moderator';

    /** Every permission in the admin area, with the text shown on the dashboard. */
    public const PERMISSIONS = [
        'view-articles' => 'View articles and export them to PDF',
        'write-articles' => 'Create articles, submit them for review and correct returned ones',
        'edit-all-articles' => 'Edit, delete and restore every article',
        'view-submissions' => 'View every submitted article and its review history',
        'review-articles' => 'Approve or return submitted articles',
        'manage-categories' => 'Manage article categories',
        'manage-admins' => 'Manage administrator accounts',
        'view-all-logs' => 'View the activity of every administrator',
    ];

    public function can(string $permission): bool
    {
        return in_array($permission, match ($this) {
            self::SuperAdmin => array_keys(self::PERMISSIONS),
            self::Admin => ['view-articles', 'write-articles', 'manage-categories'],
            self::Moderator => ['view-articles', 'view-submissions'],
        }, true);
    }

    public function description(): string
    {
        return match ($this) {
            self::SuperAdmin => 'Full access, including administrator accounts.',
            self::Admin => 'Writes and submits articles and manages categories.',
            self::Moderator => 'Reads submitted and published articles.',
        };
    }
}
