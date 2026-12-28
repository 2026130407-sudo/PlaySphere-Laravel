<?php

namespace App\Http\Requests\Admin;

use App\Enums\RoleName;
use App\Models\Admin;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/** The account form, for new and for existing administrators. */
class AdminRequest extends FormRequest
{
    /** Roles that can be given in the browser. A Super Admin is only created on the command line. */
    public const ROLES = [RoleName::Admin, RoleName::Moderator];

    public function authorize(): bool
    {
        return $this->user()->can('manage-admins');
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('email'))) {
            $this->merge(['email' => Str::lower($this->input('email'))]);
        }
    }

    public function rules(): array
    {
        $account = $this->route('admin');
        $role = [Rule::in(array_column(self::ROLES, 'value'))];

        $rules = [
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:190', Rule::unique(Admin::class)->ignore($account)],
            'role' => ! $account || $this->user()->can('changeRole', $account) ? ['required', ...$role] : ['prohibited'],
        ];

        // the status and password of an existing account have their own buttons and pages
        return $account ? $rules : $rules + [
            'status' => ['required', Rule::in(['active', 'blocked'])],
            'password' => ['required', 'string', 'confirmed', Password::defaults()],
        ];
    }

    public function messages(): array
    {
        return [
            'email.unique' => 'There is already an account with this email.',
            'role.required' => 'Choose a role.',
            'role.in' => 'You cannot choose this role.',
            'role.prohibited' => 'The role of a Super Admin cannot be changed.',
            'status.*' => 'Choose active or blocked.',
        ];
    }
}
