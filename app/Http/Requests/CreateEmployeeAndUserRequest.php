<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

class CreateEmployeeAndUserRequest extends SaveEmployeeRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return parent::authorize()
            && ($this->user()?->hasPermissionScope('employees.view', 'ALL') ?? false)
            && ($this->user()?->hasPermissionScope('employees.link-user', 'ALL') ?? false)
            && ($this->user()?->hasPermissionScope('users.view', 'ALL') ?? false)
            && ($this->user()?->hasPermissionScope('users.create', 'ALL') ?? false)
            && (! $this->filled('account.role_ids') || ($this->user()?->hasPermissionScope('users.assign-roles', 'ALL') ?? false));
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'account' => ['required', 'array:name,username,email,password,role_ids'],
            'account.name' => ['required', 'string', 'max:255'],
            'account.username' => ['required', 'alpha_dash:ascii', 'max:255', Rule::unique('users', 'username')],
            'account.email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'account.password' => ['required', 'string', 'min:8', 'max:255'],
            'account.role_ids' => ['sometimes', 'array'],
            'account.role_ids.*' => ['integer', 'distinct', Rule::exists('roles', 'id')],
        ];
    }
}
