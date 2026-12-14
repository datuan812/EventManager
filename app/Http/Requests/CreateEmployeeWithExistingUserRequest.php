<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

class CreateEmployeeWithExistingUserRequest extends SaveEmployeeRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return parent::authorize()
            && ($this->user()?->hasPermissionScope('employees.view', 'ALL') ?? false)
            && ($this->user()?->hasPermissionScope('employees.link-user', 'ALL') ?? false)
            && ($this->user()?->hasPermissionScope('users.view', 'ALL') ?? false);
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
            'user_id' => ['required', 'integer', Rule::exists('users', 'id'), Rule::unique('employees', 'user_id')],
        ];
    }
}
