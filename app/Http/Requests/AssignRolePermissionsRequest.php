<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AssignRolePermissionsRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->hasPermissionScope('roles.assign-permissions', 'ALL') ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'permissions' => ['present', 'array'],
            'permissions.*.id' => ['required', 'integer', 'exists:permissions,id'],
            'permissions.*.scope' => ['required', Rule::in(['NONE', 'SELF', 'ASSIGNED', 'MANAGED', 'ALL'])],
            'role_updated_at' => ['nullable', 'date'],
        ];
    }
}
