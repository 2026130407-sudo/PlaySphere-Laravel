<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PasswordRequest;
use App\Models\Admin;
use App\Services\AdminAccounts;
use App\Support\Login;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/** Changing the own password, and setting a new one for another administrator. */
class PasswordController extends Controller
{
    public function __construct(private AdminAccounts $accounts) {}

    public function edit(): View
    {
        return view('admin.password.form', ['account' => null]);
    }

    public function update(PasswordRequest $request): RedirectResponse
    {
        $this->accounts->setPassword($request->user(), $request->user(), $request->validated('password'));
        Login::renew('admin');
        // the cookie of "Keep me logged in" belongs to the old password
        $request->session()->forget(Login::REMEMBERED);

        return redirect()->route('admin.dashboard')->with('status', 'Your password was changed. Other devices were logged out.');
    }

    public function editFor(Admin $admin): View
    {
        Gate::authorize('resetPassword', $admin);

        return view('admin.password.form', ['account' => $admin]);
    }

    public function updateFor(PasswordRequest $request, Admin $admin): RedirectResponse
    {
        $this->accounts->setPassword($request->user(), $admin, $request->validated('password'));

        return redirect()->route('admin.admins.show', $admin)->with('status', 'The password was reset. Give it to its owner privately and ask them to change it.');
    }
}
