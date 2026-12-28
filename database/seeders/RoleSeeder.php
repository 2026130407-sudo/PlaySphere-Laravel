<?php

namespace Database\Seeders;

use App\Enums\RoleName;
use App\Models\AdminRole;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        foreach (RoleName::cases() as $role) {
            AdminRole::updateOrCreate(['name' => $role], ['description' => $role->description()]);
        }
    }
}
