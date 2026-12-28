<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class PlayerUsername implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! preg_match('/^[A-Za-z0-9][A-Za-z0-9._-]{1,14}[A-Za-z0-9]$/D', $value)) {
            $fail('Use 3 to 16 letters, numbers, dots, dashes or underscores. Start and end with a letter or number.');
        } elseif (in_array(preg_replace('/[._-]/', '', strtolower($value)), config('playsphere.reserved_names'), true)) {
            $fail('This username is reserved. Please choose another one.');
        }
    }
}
