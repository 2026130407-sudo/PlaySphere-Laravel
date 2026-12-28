<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ActivityAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\LoginRequest;
use App\Services\ActivityLogger;
use App\Support\Login;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function __construct(private ActivityLogger $activity) {}

    public function create(): View
    {
        return view('admin.auth.login');
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();
        $request->session()->put(Login::REMEMBERED, $request->boolean('remember'));

        $admin = $request->user('admin');
        $admin->forceFill(['last_login_at' => now()])->save();
        $this->activity->log($admin, ActivityAction::Login, $admin, 'Logged in');

        return redirect()->intended(route('admin.dashboard'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        $admin = $request->user();
        $this->activity->log($admin, ActivityAction::Logout, $admin, 'Logged out');

        Login::end('admin');

        return redirect()->route('admin.login')->with('status', 'You have been logged out.');
    }
}
