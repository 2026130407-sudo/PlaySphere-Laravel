<?php

namespace Tests\Feature\Admin;

use App\Enums\RoleName;
use App\Models\Admin;
use Illuminate\Database\Eloquent\MassAssignmentException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\AdminTestCase;

class RoleTest extends AdminTestCase
{
    public static function roles(): array
    {
        return [
            'Super Admin' => [RoleName::SuperAdmin, ['view-articles', 'write-articles', 'edit-all-articles', 'view-submissions', 'review-articles', 'manage-categories', 'manage-admins', 'view-all-logs', 'view-games', 'manage-games', 'publish-games', 'manage-game-providers', 'view-players', 'view-player-moods']],
            'Admin' => [RoleName::Admin, ['view-articles', 'write-articles', 'manage-categories', 'view-games', 'manage-games', 'view-players']],
            'Moderator' => [RoleName::Moderator, ['view-articles', 'view-submissions', 'view-games']],
        ];
    }

    #[DataProvider('roles')]
    public function test_each_role_has_exactly_its_permissions(RoleName $role, array $allowed): void
    {
        $admin = Admin::factory()->withRole($role)->create();

        foreach (array_keys(RoleName::PERMISSIONS) as $permission) {
            $this->assertSame(in_array($permission, $allowed, true), $admin->can($permission), $role->value.': '.$permission);
        }

        $this->actingAs($admin)->get('/admin/dashboard')->assertOk()->assertSee($role->value);
    }

    public function test_role_and_status_cannot_be_set_through_a_form(): void
    {
        $this->expectException(MassAssignmentException::class);
        new Admin(['name' => 'X', 'role_id' => 1, 'is_active' => true]);
    }
}
