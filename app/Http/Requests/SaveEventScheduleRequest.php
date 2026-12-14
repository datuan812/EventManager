<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveEventScheduleRequest extends FormRequest
{
    public function messages(): array
    {
        return ['required' => 'Vui lòng nhập :attribute.', 'after' => ':Attribute phải sau thời gian bắt đầu.', 'date' => ':Attribute không hợp lệ.', 'exists' => ':Attribute không hợp lệ.'];
    }

    public function attributes(): array
    {
        return ['name' => 'tên lịch trình', 'starts_at' => 'thời gian bắt đầu', 'ends_at' => 'thời gian kết thúc', 'event_location_id' => 'địa điểm'];
    }

    public function authorize(): bool
    {
        return ($this->user()?->can('manageSchedules', $this->route('event')) ?? false)
            && (! $this->has('event_location_id') || $this->user()->hasPermissionScope('venues.view', 'ALL'));
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'], 'type' => ['nullable', 'string', 'max:80'],
            'event_location_id' => ['nullable', 'integer', Rule::exists('event_locations', 'id')->where('event_id', $this->route('event')->id)],
            'starts_at' => ['required', 'date'], 'ends_at' => ['required', 'date', 'after:starts_at'],
            'description' => ['nullable', 'string'], 'notes' => ['nullable', 'string'],
        ];
    }
}
