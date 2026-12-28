<?php

namespace App\Console\Commands;

use App\Enums\RoleName;
use App\Models\AdminRole;
use App\Services\AdminAccounts;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

/** The only way to create the first administrator: there is no public registration. */
class CreateSuperAdmin extends Command
{
    protected $signature = 'admin:create-super';

    protected $description = 'Create a Super Admin account';

    public function handle(AdminAccounts $accounts): int
    {
        if (! AdminRole::where('name', RoleName::SuperAdmin)->exists()) {
            $this->error('The roles are missing. Run "php artisan db:seed" first.');

            return self::FAILURE;
        }

        $data = [
            'name' => $this->ask('Name'),
            'email' => $this->ask('Email'),
            'password' => $this->secret('Password (hidden while typing)'),
            'password_confirmation' => $this->secret('Repeat the password'),
        ];

        $check = Validator::make($data, [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:190', 'unique:admins'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        if ($check->fails()) {
            array_map($this->error(...), $check->errors()->all());

            return self::FAILURE;
        }

        $accounts->create(null, $check->validated(), RoleName::SuperAdmin);
        $this->info('Super Admin created.');

        return self::SUCCESS;
    }
}
