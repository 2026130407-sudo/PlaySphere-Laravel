<?php

namespace App\Http\Controllers\Admin;

use App\Enums\RoleName;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AdminRequest;
use App\Models\Admin;
use App\Services\AdminAccounts;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/** Administrator accounts. The routes only let Super Admins in. Accounts are blocked, never deleted. */
class AdminController extends Controller
{
    public function __construct(private AdminAccounts $accounts) {}

    public function index(): View
    {
        return view('admin.admins.index', ['admins' => Admin::with('role')->orderBy('name')->orderBy('id')->paginate(10)]);
    }

    public function create(): View
    {
        return view('admin.admins.form', ['account' => null]);
    }

    public function store(AdminRequest $request): RedirectResponse
    {
        $account = $this->accounts->create(
            $request->user(),
            $request->safe()->only(['name', 'email', 'password']),
            RoleName::from($request->validated('role')),
            $request->validated('status') === 'active',
        );

        return redirect()->route('admin.admins.show', $account)->with('status', 'The account was created. Give the password to its owner privately and ask them to change it.');
    }

    public function show(Admin $admin): View
    {
        return view('admin.admins.show', [
            'account' => $admin->loadCount('articles'),
            'logs' => $admin->activityLogs()->latest('id')->limit(5)->get(),
        ]);
    }

    public function edit(Admin $admin): View
    {
        return view('admin.admins.form', ['account' => $admin]);
    }

    public function update(AdminRequest $request, Admin $admin): RedirectResponse
    {
        $this->accounts->update($request->user(), $admin, $request->validated('name'), $request->validated('email'),
            RoleName::tryFrom($request->validated('role', '')));

        return redirect()->route('admin.admins.show', $admin)->with('status', 'The account was saved.');
    }

    public function block(Request $request, Admin $admin): RedirectResponse
    {
        Gate::authorize('block', $admin);
        $blocked = $this->accounts->block($request->user(), $admin);

        return redirect()->route('admin.admins.show', $admin)->with($blocked
            ? ['status' => 'The account was blocked and logged out.']
            : ['error' => 'The account was not blocked, because one active Super Admin must remain.']);
    }

    public function unblock(Request $request, Admin $admin): RedirectResponse
    {
        $this->accounts->unblock($request->user(), $admin);

        return redirect()->route('admin.admins.show', $admin)->with('status', 'The account is active again.');
    }
}
