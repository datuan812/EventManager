<?php

namespace App\Http\Requests;

use App\Models\Event;
use App\Services\WorkVisibility;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveEventTaskRequest extends FormRequest
{
    public function messages(): array
    {
        return ['required' => 'Vui lòng nhập :attribute.', 'unique' => ':Attribute đã được sử dụng.', 'after' => ':Attribute phải sau thời gian bắt đầu.', 'date' => ':Attribute không hợp lệ.', 'exists' => ':Attribute không hợp lệ.'];
    }

    public function attributes(): array
    {
        return ['name' => 'tên công việc', 'code' => 'mã công việc', 'starts_at' => 'thời gian bắt đầu', 'due_at' => 'hạn hoàn thành', 'employee_id' => 'người thực hiện', 'event_schedule_id' => 'lịch trình', 'department_id' => 'phòng ban'];
    }

    public function authorize(): bool
    {
        $event = $this->route('event');
        if (! $event instanceof Event) {
            return false;
        }
        $task = $this->route('task');
        $permission = $task ? 'event-tasks.update' : 'event-tasks.create';
        if (! app(WorkVisibility::class)->canEvent($this->user(), $event, $permission)) {
            return false;
        }
        if ($this->has('employee_id') && (! $task || (string) $task->employee_id !== (string) $this->input('employee_id')) && (! $this->user()->hasPermissionScope('employees.view', 'ALL') || ! app(WorkVisibility::class)->canEvent($this->user(), $event, 'event-tasks.assign'))) {
            return false;
        }
        if ($this->has('department_id') && (string) ($task?->department_id) !== (string) $this->input('department_id') && ! $this->user()->hasPermissionScope('departments.view', 'ALL')) {
            return false;
        }

        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'], 'code' => ['nullable', 'string', 'max:80', Rule::unique('event_tasks', 'code')->ignore($this->route('task'))],
            'employee_id' => ['nullable', 'integer', Rule::exists('employees', 'id')->whereNull('deleted_at')],
            'event_schedule_id' => ['nullable', 'integer', Rule::exists('event_schedules', 'id')->where('event_id', $this->route('event')->id)],
            'department_id' => ['nullable', 'integer', Rule::exists('departments', 'id')->whereNull('deleted_at')],
            'description' => ['nullable', 'string'], 'notes' => ['nullable', 'string'], 'priority' => ['required', Rule::in(['LOW', 'NORMAL', 'HIGH', 'URGENT'])],
            'starts_at' => ['nullable', 'date'], 'due_at' => ['nullable', 'date', Rule::when($this->filled('starts_at'), ['after:starts_at'])],
        ];
    }
}
