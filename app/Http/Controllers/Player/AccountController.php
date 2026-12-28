<?php

namespace App\Http\Controllers\Player;

use App\Http\Controllers\Controller;
use App\Http\Requests\Player\PasswordRequest;
use App\Http\Requests\Player\ProfileRequest;
use App\Http\Requests\Player\RegisterRequest;
use App\Services\Player\Accounts;
use App\Services\Player\AvatarChoice;
use App\Services\Player\PlayerState;
use App\Services\Player\ProfileSettings;
use App\Support\Login;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** The account of the player who is logged in. No request ever names the account it is about. */
class AccountController extends Controller
{
    public function register(RegisterRequest $request, Accounts $accounts): JsonResponse
    {
        Login::start('player', $accounts->register($request->safe(['username', 'email', 'password']), $request->ip()));

        return $this->ok();
    }

    public function login(Request $request, Accounts $accounts): JsonResponse
    {
        $accounts->login($request->input('login'), $request->input('password'), $request->ip());

        return $this->ok();
    }

    public function logout(): JsonResponse
    {
        Login::end('player');

        return $this->ok();
    }

    public function password(PasswordRequest $request, Accounts $accounts): JsonResponse
    {
        $accounts->changePassword($request->user(), $request->validated('password'));

        // the login was renewed, so the open page needs the new tokens to go on
        return $this->ok(['page' => session(Login::PAGE), 'csrf' => csrf_token()]);
    }

    public function state(Request $request, PlayerState $state): JsonResponse
    {
        return $this->ok(['user' => ['name' => $request->user()->username], 'state' => $state->for($request->user())]);
    }

    public function profile(ProfileRequest $request, ProfileSettings $settings): JsonResponse
    {
        return $this->ok($settings->save($request->user(), $request->only('username', 'name', 'bio', 'dob', 'gender')));
    }

    public function preferences(Request $request, ProfileSettings $settings): JsonResponse
    {
        $settings->savePreferences($request->user(), $request->json()->all());

        return $this->ok();
    }

    public function avatar(Request $request, AvatarChoice $avatar): JsonResponse
    {
        return $this->ok($avatar->save($request->user(), $request->json()->all()));
    }

    public function clear(Request $request, ProfileSettings $settings): JsonResponse
    {
        return $this->ok($settings->clear($request->user(), false));
    }

    public function reset(Request $request, ProfileSettings $settings): JsonResponse
    {
        return $this->ok($settings->clear($request->user(), true));
    }
}
