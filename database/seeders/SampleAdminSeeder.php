<?php

namespace Database\Seeders;

use App\Enums\RoleName;
use App\Models\Admin;
use App\Models\AdminRole;
use Illuminate\Database\Seeder;

/** One made-up account for every role that nobody has yet, for demonstrations. The password comes from SAMPLE_ADMIN_PASSWORD in .env. */
class SampleAdminSeeder extends Seeder
{
    public function run(): void
    {
        $password = config('playsphere.sample_admin_password');

        if (! app()->environment('local', 'testing') || ! $password) {
            return;
        }

        $accounts = [
            'superadmin@example.test' => ['Sample Super Admin', RoleName::SuperAdmin],
            'admin@example.test' => ['Sample Admin', RoleName::Admin],
            'moderator@example.test' => ['Sample Moderator', RoleName::Moderator],
        ];

        foreach ($accounts as $email => [$name, $role]) {
            if (Admin::where('email', $email)->orWhereRelation('role', 'name', $role)->exists()) {
                continue;
            }

            $admin = new Admin(['name' => $name, 'email' => $email, 'password' => $password]);
            $admin->role()->associate(AdminRole::where('name', $role)->firstOrFail())->save();
        }
    }
}
