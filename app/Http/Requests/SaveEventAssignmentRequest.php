<?php

namespace App\Http\Requests;

use App\Models\Event;
use App\Services\WorkVisibility;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveEventAssignmentRequest extends FormRequest
{
    public function messages(): array
    {
        return ['required' => 'Vui lòng nhập :attribute.', 'after' => ':Attribute phải sau thời gian bắt đầu.', 'date' => ':Attribute không hợp lệ.', 'exists' => ':Attribute không hợp lệ.', 'distinct' => ':Attribute không được trùng lặp.'];
    }

    public function attributes(): array
    {
        return ['employee_ids' => 'nhân viên', 'starts_at' => 'thời gian bắt đầu', 'ends_at' => 'thời gian kết thúc', 'event_schedule_id' => 'lịch trình', 'event_location_id' => 'địa điểm'];
    }

    public function authorize(): bool
    {
        $event = $this->route('event');

        return $event instanceof Event && $this->user()->hasPermissionScope('employees.view', 'ALL') && app(WorkVisibility::class)->canEvent($this->user(), $event, 'event-assignments.create');
    }

    public function rules(): array
    {
        return [
            'employee_ids' => ['required', 'array', 'min:1', 'max:100'], 'employee_ids.*' => ['integer', 'distinct', Rule::exists('employees', 'id')->whereNull('deleted_at')],
            'event_schedule_id' => ['nullable', 'integer', Rule::exists('event_schedules', 'id')->where('event_id', $this->route('event')->id)],
            'event_location_id' => ['nullable', 'integer', Rule::exists('event_locations', 'id')->where('event_id', $this->route('event')->id)],
            'starts_at' => ['required', 'date'], 'ends_at' => ['required', 'date', 'after:starts_at'], 'role_name' => ['nullable', 'string', 'max:255'], 'notes' => ['nullable', 'string'], 'accept_conflicts' => ['sometimes', 'boolean'],
        ];
    }
}
