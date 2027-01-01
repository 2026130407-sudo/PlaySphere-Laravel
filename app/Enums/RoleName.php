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
        'manage-categories' => 'Manage the categories of articles and games',
        'view-games' => 'View every game, its versions and its status',
        'manage-games' => 'Add games, upload ZIP files, preview them and edit games that are not published',
        'publish-games' => 'Publish, unpublish, archive and delete games, edit published games and set rewards',
        'manage-game-providers' => 'Manage the approved websites for external games',
        'view-players' => 'View players with their email, XP, points, games and rewards',
        'view-player-moods' => 'See the mood check-ins of players',
        'manage-admins' => 'Manage administrator accounts',
        'view-all-logs' => 'View the activity of every administrator',
    ];

    public function can(string $permission): bool
    {
        return in_array($permission, match ($this) {
            self::SuperAdmin => array_keys(self::PERMISSIONS),
            self::Admin => ['view-articles', 'write-articles', 'manage-categories', 'view-games', 'manage-games', 'view-players'],
            self::Moderator => ['view-articles', 'view-submissions', 'view-games'],
        }, true);
    }

    public function description(): string
    {
        return match ($this) {
            self::SuperAdmin => 'Full access, including administrator accounts.',
            self::Admin => 'Writes and submits articles, manages categories and prepares games.',
            self::Moderator => 'Reads submitted and published articles and the list of games.',
        };
    }
}
