<?php

namespace App\Http\Requests\Admin;

use App\Models\Admin;
use App\Support\Login;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginRequest extends FormRequest
{
    private const WINDOW = 900;

    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email', 'max:190'],
            'password' => ['required', 'string', 'max:72'],
        ];
    }

    /** Logs the administrator in, or stops with one message that is the same for every reason. */
    public function authenticate(): void
    {
        // the database treats "é" and "e" as the same letter, so the counter has to do the same
        $email = Str::transliterate(Str::lower($this->string('email')));
        $account = 'admin-login|'.$email.'|'.$this->ip();
        $limits = [$account => 5, 'admin-login-ip|'.$this->ip() => 30, 'admin-login-name|'.$email => 50];

        foreach ($limits as $key => $max) {
            if (RateLimiter::tooManyAttempts($key, $max)) {
                $minutes = (int) ceil(RateLimiter::availableIn($key) / 60);

                throw ValidationException::withMessages(['email' => 'Too many login attempts. Please try again in '.$minutes.' '.Str::plural('minute', $minutes).'.']);
            }
        }

        $credentials = $this->only('email', 'password') + ['is_active' => true];

        if (Admin::where('email', $credentials['email'])->where('is_active', true)->doesntExist()) {
            Hash::check($credentials['password'], Login::NOBODY);
        }

        if (! Auth::guard('admin')->attempt($credentials, $this->boolean('remember'))) {
            array_map(fn (string $key) => RateLimiter::hit($key, self::WINDOW), array_keys($limits));
            // neither the address nor the password: people type passwords into the wrong field
            Log::warning('Failed login on the admin side', ['ip' => $this->ip()]);

            throw ValidationException::withMessages(['email' => 'The email or password is not correct.']);
        }

        RateLimiter::clear($account);
    }
}
