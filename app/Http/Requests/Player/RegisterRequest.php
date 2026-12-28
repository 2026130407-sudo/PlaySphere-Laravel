<?php

namespace App\Http\Requests\Player;

use App\Rules\PlayerPassword;
use App\Rules\PlayerUsername;
use Illuminate\Foundation\Http\FormRequest;

class RegisterRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge(array_map(fn ($value) => is_string($value) ? trim($value) : $value, $this->only('username', 'email')));
    }

    public function rules(): array
    {
        $text = fn (string $name) => is_string($this->input($name)) ? $this->input($name) : '';

        return [
            'username' => ['bail', 'required', new PlayerUsername],
            'email' => ['bail', 'required', 'string', 'max:190', 'email:filter'],
            'password' => ['bail', 'required', new PlayerPassword($text('username'), $text('email'))],
            'confirm' => ['required', 'same:password'],
        ];
    }

    public function messages(): array
    {
        return [
            'username.required' => 'Please choose a username.',
            'email.required' => 'Please enter your email address.',
            'email.*' => 'Please enter a valid email address.',
            'password.required' => 'Use at least 8 characters.',
            'confirm.*' => 'The two passwords are not the same.',
        ];
    }
}
