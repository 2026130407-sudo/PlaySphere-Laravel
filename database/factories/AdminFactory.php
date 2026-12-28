<?php

namespace Database\Factories;

use App\Enums\RoleName;
use App\Models\AdminRole;
use Illuminate\Database\Eloquent\Factories\Factory;

class AdminFactory extends Factory
{
    public const PASSWORD = 'Test-password-1';

    public function definition(): array
    {
        return [
            'role_id' => fn () => $this->roleId(RoleName::Admin),
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'password' => self::PASSWORD,
            'is_active' => true,
        ];
    }

    public function withRole(RoleName $role): static
    {
        return $this->state(fn () => ['role_id' => $this->roleId($role)]);
    }

    public function blocked(): static
    {
        return $this->state(['is_active' => false]);
    }

    private function roleId(RoleName $role): int
    {
        return AdminRole::firstOrCreate(['name' => $role], ['description' => $role->description()])->id;
    }
}
