<?php

namespace App\Http\Controllers\Player;

use App\Http\Controllers\Controller;
use App\Models\Player;
use App\Rules\PlayerPassword;
use App\Support\Login;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\View\View;

/** "Forgot your password?" with a link by e-mail. The answers never say whether an address has an account. */
class PasswordResetController extends Controller
{
    private const SENT = 'If an account with this email address exists, a link to choose a new password is on its way. It works for 60 minutes.';

    public function request(): View
    {
        // with the "log" mailer nothing leaves this computer, and the page says so
        return view('player.forgot-password', ['delivers' => ! in_array(config('mail.default'), ['log', 'array'], true)]);
    }

    public function email(Request $request): RedirectResponse
    {
        $email = $request->validate(['email' => ['bail', 'required', 'string', 'max:190', 'email:filter']], ['email.*' => 'Please enter a valid email address.'])['email'];
        // sent after the answer: neither a broken mail server (it is logged) nor the time for sending shows whether the address has an account
        defer(fn () => Password::broker('players')->sendResetLink(['email' => $email, 'is_active' => true]));

        return back()->with('status', self::SENT);
    }

    public function form(Request $request, string $token): View
    {
        $email = $request->query('email');

        return view('player.reset-password', ['token' => $token, 'email' => is_string($email) ? $email : '']);
    }

    public function reset(Request $request): RedirectResponse
    {
        $email = is_string($request->input('email')) ? $request->input('email') : '';
        // the username is only compared for whoever has the right link, so nobody can find out who has which address
        $broker = Password::broker('players');
        $token = is_string($request->input('token')) ? $request->input('token') : '';
        $owner = $broker->getUser(['email' => $email, 'is_active' => true]);
        $username = $owner && $broker->tokenExists($owner, $token) ? $owner->username : '';
        $data = $request->validate([
            'token' => ['required', 'string'], 'email' => ['bail', 'required', 'string', 'email:filter'],
            'password' => ['bail', 'required', new PlayerPassword($username, $email)], 'password_confirmation' => ['required', 'same:password'],
        ], ['email.*' => 'Please enter a valid email address.', 'password.required' => 'Use at least 8 characters.', 'password_confirmation.*' => 'The two passwords are not the same.']);

        // other devices are logged out, because their session belongs to the old password
        $result = $broker->reset($data + ['is_active' => true], function (Player $player, string $password) {
            $player->password = $password;
            $player->save();
        });

        // whoever is logged in here would be sent past the login page and never see the message
        if ($result === Password::PASSWORD_RESET && auth('player')->check()) {
            Login::end('player');
        }

        return $result === Password::PASSWORD_RESET
            ? redirect()->route('login')->with('status', 'Your password was changed. Please log in with the new one.')
            : back()->withInput(['email' => $email])->withErrors(['email' => 'This link is not valid any more, or it belongs to another email address. Please ask for a new one.']);
    }
}
