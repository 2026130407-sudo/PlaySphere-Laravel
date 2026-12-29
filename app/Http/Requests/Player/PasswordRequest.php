<?php

namespace App\Http\Requests\Player;

use App\Rules\PlayerPassword;
use App\Support\Limits;
use Illuminate\Foundation\Http\FormRequest;

class PasswordRequest extends FormRequest
{
    // the first problem is enough: without the current password the others do not matter
    protected $stopOnFirstFailure = true;

    /** Nobody may try out passwords at a computer that was left logged in. */
    protected function prepareForValidation(): void
    {
        Limits::check('password:'.$this->user()->id, 10, 900, 'Too many attempts. Please wait 15 minutes and try again.');
    }

    public function rules(): array
    {
        // a player who joined with Google, Facebook or Apple has no password yet and sets the first one
        $current = $this->user()->password === null ? [] : ['current' => ['bail', 'required', 'string', 'max:72', 'current_password:player']];

        return $current + [
            'password' => ['bail', 'required', new PlayerPassword($this->user()->username, $this->user()->email ?? '')],
            'confirm' => ['required', 'same:password'],
        ];
    }

    public function messages(): array
    {
        return ['current.*' => 'This is not your current password.', 'password.required' => 'Use at least 8 characters.', 'confirm.*' => 'The two passwords are not the same.'];
    }
}
