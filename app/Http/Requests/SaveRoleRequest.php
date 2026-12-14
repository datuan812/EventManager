<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveRoleRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->hasPermissionScope($this->isMethod('POST') ? 'roles.create' : 'roles.update', 'ALL') ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'code' => [$this->isMethod('POST') ? 'required' : 'prohibited', 'string', 'alpha_dash:ascii', 'max:255', Rule::unique('roles', 'code')],
            'name' => ['required', 'string', 'max:255'],
        ];
    }
}
