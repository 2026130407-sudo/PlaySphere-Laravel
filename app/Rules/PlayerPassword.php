<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class PlayerPassword implements ValidationRule
{
    public function __construct(private string $username = '', private string $email = '') {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $value = is_string($value) ? $value : '';
        $lower = strtolower($value);

        if (mb_strlen($value) < 8) {
            $fail('Use at least 8 characters.');
        } elseif (strlen($value) > 72) {
            $fail('This password is too long. Use at most 72 characters.');
        } elseif (! preg_match('/\p{L}/u', $value) || ! preg_match('/[^\p{L}\s]/u', $value)) {
            $fail('Use at least one letter and one number or symbol.');
        } elseif (in_array($lower, [...config('playsphere.weak_passwords'), strtolower($this->username), strtolower($this->email)], true)) {
            $fail('This password is too easy to guess.');
        }
    }
}
