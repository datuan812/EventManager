<?php

namespace App\Http\Requests;

use App\Models\Event;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveEventRequest extends FormRequest
{
    public function messages(): array
    {
        return ['required' => 'Vui lòng nhập :attribute.', 'unique' => ':Attribute đã được sử dụng.', 'after' => ':Attribute phải sau thời gian bắt đầu.', 'date' => ':Attribute không hợp lệ.', 'exists' => ':Attribute không hợp lệ.', 'distinct' => ':Attribute không được trùng lặp.'];
    }

    public function attributes(): array
    {
        return ['code' => 'mã sự kiện', 'name' => 'tên sự kiện', 'starts_at' => 'thời gian bắt đầu', 'ends_at' => 'thời gian kết thúc', 'customer_id' => 'khách hàng', 'customer_contact_id' => 'người liên hệ', 'venue_ids' => 'địa điểm', 'manager_ids' => 'người phụ trách'];
    }

    public function authorize(): bool
    {
        $event = $this->route('event');
        if (! ($event ? $this->user()?->can('update', $event) : $this->user()?->can('create', Event::class))) {
            return false;
        }
        if (($this->has('customer_id') || $this->has('customer_contact_id')) && ! $this->user()->hasPermissionScope('customers.view', 'ALL')) {
            return false;
        }
        if ($this->has('venue_ids') && ! $this->user()->hasPermissionScope('venues.view', 'ALL')) {
            return false;
        }
        if ($this->has('manager_ids') && ! $this->user()->hasPermissionScope('employees.view', 'ALL')) {
            return false;
        }
        if ($event && $this->has('venue_ids') && ! $this->user()->can('manageLocations', $event)) {
            return false;
        }
        if ($event && $this->has('manager_ids') && ! $this->user()->can('manageManagers', $event)) {
            return false;
        }
        if (! $event && $this->has('venue_ids') && ! $this->user()->hasPermissionScope('events.manage-locations', 'ALL')) {
            return false;
        }
        if (! $event && $this->has('manager_ids') && ! $this->user()->hasPermissionScope('events.manage-managers', 'ALL')) {
            return false;
        }

        return true;
    }

    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'max:80', Rule::unique('events', 'code')->ignore($this->route('event'))],
            'name' => ['required', 'string', 'max:255'], 'type' => ['nullable', 'string', 'max:80'],
            'customer_id' => ['sometimes', 'nullable', 'integer', Rule::exists('customers', 'id')->whereNull('deleted_at')],
            'customer_contact_id' => ['sometimes', 'nullable', 'integer', Rule::exists('customer_contacts', 'id')->where('customer_id', $this->input('customer_id'))],
            'starts_at' => ['required', 'date'], 'ends_at' => ['required', 'date', 'after:starts_at'],
            'description' => ['nullable', 'string'], 'notes' => ['nullable', 'string'],
            'venue_ids' => ['sometimes', 'array'], 'venue_ids.*' => ['integer', 'distinct', Rule::exists('venues', 'id')->whereNull('deleted_at')],
            'manager_ids' => ['sometimes', 'array'], 'manager_ids.*' => ['integer', 'distinct', Rule::exists('employees', 'id')->whereNull('deleted_at')],
        ];
    }
}
