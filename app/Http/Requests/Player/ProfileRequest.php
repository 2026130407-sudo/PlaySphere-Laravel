<?php

namespace App\Http\Requests\Player;

use App\Rules\PlayerUsername;
use App\Services\Player\ProfileSettings;
use App\Support\Clock;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProfileRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $name = $this->input('username');
        $this->merge(['username' => is_string($name) ? trim($name) : $this->user()->username]);
    }

    public function rules(): array
    {
        return [
            // an old name stays valid even when the rules for new names change
            'username' => $this->input('username') === $this->user()->username ? [] : ['bail', 'required', new PlayerUsername],
            'dob' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:1900-01-01', 'before_or_equal:'.Clock::today()],
            'gender' => ['nullable', Rule::in(ProfileSettings::GENDERS)],
            'name' => ['nullable', 'string'],
            'bio' => ['nullable', 'string'],
        ];
    }

    public function messages(): array
    {
        return ['username.required' => 'Please choose a username.', 'dob.*' => 'Please enter a real date of birth.', 'gender.*' => 'Please choose one of the options.'];
    }
}
