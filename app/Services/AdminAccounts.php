<?php

namespace App\Services;

use App\Enums\ActivityAction;
use App\Enums\RoleName;
use App\Models\Admin;
use App\Models\AdminRole;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Changes administrator accounts. Each change and its log entry are saved together or not at all. */
class AdminAccounts
{
    public function __construct(private ActivityLogger $activity) {}

    /** @param array{name: string, email: string, password: string} $data */
    public function create(?Admin $by, array $data, RoleName $role, bool $active = true): Admin
    {
        return DB::transaction(function () use ($by, $data, $role, $active) {
            $account = new Admin($data);
            $account->is_active = $active;
            $account->role()->associate($this->role($role))->save();
            $this->activity->log($by, ActivityAction::AdminCreate, $account,
                'Created the account of '.$account->name.' ('.$role->value.($active ? '' : ', blocked').')');

            return $account;
        });
    }

    /** @param ?RoleName $role null when the role stays the same */
    public function update(Admin $by, Admin $account, string $name, string $email, ?RoleName $role): void
    {
        DB::transaction(function () use ($by, $account, $name, $email, $role) {
            $oldName = $account->name;
            $oldRole = $account->role->name;
            $account->fill(['name' => $name, 'email' => $email]);

            if ($role && $role !== $oldRole) {
                $account->role()->associate($this->role($role));
            }

            $changes = array_filter([
                $account->isDirty('name') ? 'name (was '.$oldName.')' : null,
                $account->isDirty('email') ? 'email' : null,
                $account->isDirty('role_id') ? 'role ('.$oldRole->value.' to '.$role->value.')' : null,
            ]);

            if ($changes) {
                $account->save();
                $this->activity->log($by, ActivityAction::AdminUpdate, $account, 'Changed the account of '.$name.': '.implode(', ', $changes));
            }
        });
    }

    /** Returns false when this would leave no active Super Admin. */
    public function block(Admin $by, Admin $account): bool
    {
        return DB::transaction(function () use ($by, $account) {
            // Locked, so two Super Admins cannot block each other at the same moment
            $superAdmins = Admin::where('role_id', $this->role(RoleName::SuperAdmin)->id)->where('is_active', true)
                ->orderBy('id')->lockForUpdate()->pluck('id');

            // only an active Super Admin may block, and one must remain
            if ($superAdmins->doesntContain($by->id) || $superAdmins->reject($account->id)->isEmpty()) {
                return false;
            }

            if ($account->refresh()->is_active) {
                $account->forceFill(['is_active' => false])->save();
                $this->forgetDevices($account); // open sessions end in EnsureAdminIsActive
                $this->activity->log($by, ActivityAction::AdminBlock, $account, 'Blocked the account of '.$account->name);
            }

            return true;
        });
    }

    public function unblock(Admin $by, Admin $account): void
    {
        DB::transaction(function () use ($by, $account) {
            if (! $account->is_active) {
                $account->forceFill(['is_active' => true])->save();
                $this->activity->log($by, ActivityAction::AdminUnblock, $account, 'Unblocked the account of '.$account->name);
            }
        });
    }

    /** Sets a new password. Every other login of the account ends with its next request, see the middleware "auth.session". */
    public function setPassword(Admin $by, Admin $account, string $password): void
    {
        DB::transaction(function () use ($by, $account, $password) {
            $account->password = $password;
            $account->save();
            $this->forgetDevices($account);

            $by->is($account)
                ? $this->activity->log($by, ActivityAction::PasswordChange, $account, 'Changed their own password')
                : $this->activity->log($by, ActivityAction::PasswordReset, $account, 'Reset the password of '.$account->name);
        });
    }

    /** Makes "keep me logged in" cookies useless. */
    private function forgetDevices(Admin $account): void
    {
        $account->setRememberToken(Str::random(60));
        $account->save();
    }

    private function role(RoleName $role): AdminRole
    {
        return AdminRole::where('name', $role)->firstOrFail();
    }
}
