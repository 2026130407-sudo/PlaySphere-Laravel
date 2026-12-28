<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

/** A new password, for the own account or, with "admin" in the address, for another one. */
class PasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        $account = $this->route('admin');

        return ! $account || $this->user()->can('resetPassword', $account);
    }

    public function rules(): array
    {
        return [
            // always the password of the person at the keyboard
            'current_password' => ['required', 'string', 'current_password'],
            'password' => ['required', 'string', 'confirmed', 'different:current_password', Password::defaults()],
        ];
    }

    public function messages(): array
    {
        return [
            'current_password.required' => 'Enter your own current password.',
            'current_password.current_password' => 'This is not your current password.',
            'password.different' => 'The new password must be different from your current password.',
        ];
    }
}
