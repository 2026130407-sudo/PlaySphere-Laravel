<?php

namespace App\Policies;

use App\Enums\GameSource;
use App\Enums\GameStatus;
use App\Models\Admin;
use App\Models\Game;

/**
 * Who may do what with a game. Laravel finds this class by its name. As with articles, an Admin prepares and a Super Admin
 * decides what players see. Whether the status allows a step is checked by App\Services\Games\GameManager, which can explain it.
 */
class GamePolicy
{
    public function viewAny(Admin $admin): bool
    {
        return $admin->can('view-games');
    }

    public function view(Admin $admin, Game $game): bool
    {
        return $admin->can('view-games');
    }

    public function create(Admin $admin): bool
    {
        return $admin->can('manage-games');
    }

    /** Changes of a published game are seen by players at once, so they need the permission to publish. */
    public function update(Admin $admin, Game $game): bool
    {
        return ! $game->trashed() && $game->status !== GameStatus::Archived
            && $admin->can($game->status === GameStatus::Published ? 'publish-games' : 'manage-games');
    }

    /** A new version of a published game waits until somebody who may publish activates it. */
    public function upload(Admin $admin, Game $game): bool
    {
        return ! $game->trashed() && $game->status !== GameStatus::Archived && $game->source === GameSource::Upload && $admin->can('manage-games');
    }

    public function preview(Admin $admin, Game $game): bool
    {
        return ! $game->trashed() && $admin->can('manage-games');
    }

    public function publish(Admin $admin, Game $game): bool
    {
        return $admin->can('publish-games');
    }
}
