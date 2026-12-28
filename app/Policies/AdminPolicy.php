<?php

namespace App\Policies;

use App\Enums\RoleName;
use App\Models\Admin;

/** Which accounts may be changed. The routes already require "manage-admins". */
class AdminPolicy
{
    /** Nobody can lock themselves out. */
    public function block(Admin $admin, Admin $account): bool
    {
        return $admin->can('manage-admins') && ! $account->is($admin);
    }

    public function changeRole(Admin $admin, Admin $account): bool
    {
        return $this->isManaged($admin, $account);
    }

    /** A Super Admin changes their own password on their own page. */
    public function resetPassword(Admin $admin, Admin $account): bool
    {
        return $this->isManaged($admin, $account);
    }

    /** Super Admins are created on the command line only and keep their role. */
    private function isManaged(Admin $admin, Admin $account): bool
    {
        return $admin->can('manage-admins') && ! $account->hasRole(RoleName::SuperAdmin);
    }
}
