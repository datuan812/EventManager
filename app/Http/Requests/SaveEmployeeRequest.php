<?php

namespace App\Http\Requests;

use App\Enums\EmployeeType;
use App\Models\Employee;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveEmployeeRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        if (($this->filled('department_id') && ! $this->user()?->hasPermissionScope('departments.view', 'ALL'))
            || ($this->filled('position_id') && ! $this->user()?->hasPermissionScope('positions.view', 'ALL'))
            || ($this->filled('manager_id') && ! $this->user()?->hasPermissionScope('employees.view', 'ALL'))) {
            return false;
        }

        return $this->isMethod('POST')
            ? ($this->user()?->can('create', Employee::class) ?? false)
            : ($this->user()?->can('update', $this->route('employee')) ?? false);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'max:80', Rule::unique('employees', 'code')->ignore($this->route('employee'))],
            'name' => ['required', 'string', 'max:255'],
            'employee_type' => ['required', Rule::enum(EmployeeType::class)],
            'gender' => ['nullable', 'string', 'max:32'],
            'date_of_birth' => ['nullable', 'date', 'before:today'],
            'started_at' => ['required', 'date', Rule::when($this->filled('date_of_birth'), ['after:date_of_birth'])],
            'ended_at' => ['nullable', 'date', 'after_or_equal:started_at'],
            'department_id' => ['nullable', 'integer', Rule::exists('departments', 'id')->whereNull('deleted_at')],
            'position_id' => ['nullable', 'integer', Rule::exists('positions', 'id')->whereNull('deleted_at')],
            'manager_id' => ['nullable', 'integer', Rule::exists('employees', 'id')->whereNull('deleted_at')],
            'phone' => ['nullable', 'string', 'max:32', 'regex:/^[0-9+(). -]+$/'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string'],
            'notes' => ['nullable', 'string'],
        ];
    }
}
