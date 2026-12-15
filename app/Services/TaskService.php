<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Employee;
use App\Models\Event;
use App\Models\EventSchedule;
use App\Models\EventTask;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TaskService
{
    public function save(Event $event, ?EventTask $task, array $data, User $actor): EventTask
    {
        return DB::transaction(function () use ($event, $task, $data, $actor): EventTask {
            $event = Event::whereKey($event->id)->lockForUpdate()->firstOrFail();
            if ($event->status === 'CANCELLED') {
                throw ValidationException::withMessages(['event' => 'Không thể tạo hoặc sửa công việc của sự kiện đã hủy.']);
            }
            if ($task) {
                $task = $event->tasks()->whereKey($task->id)->lockForUpdate()->firstOrFail();
                $visibility = app(WorkVisibility::class);
                abort_unless($visibility->tasks($actor)->whereKey($task->id)->exists() && $visibility->tasks($actor, 'event-tasks.update')->whereKey($task->id)->exists(), 403);
            } else {
                abort_unless(app(WorkVisibility::class)->canEvent($actor, $event, 'event-tasks.create'), 403);
                $task = new EventTask(['event_id' => $event->id, 'status' => 'TODO', 'assigned_by' => $actor->id]);
            }
            if (array_key_exists('employee_id', $data) && (string) $data['employee_id'] !== (string) $task->employee_id) {
                abort_unless($actor->hasPermissionScope('employees.view', 'ALL') && app(WorkVisibility::class)->canEvent($actor, $event, 'event-tasks.assign'), 403);
            }
            if (array_key_exists('department_id', $data) && (string) $data['department_id'] !== (string) $task->department_id) {
                abort_unless($actor->hasPermissionScope('departments.view', 'ALL'), 403);
            }
            if (! empty($data['employee_id']) && (int) $data['employee_id'] !== (int) $task->employee_id) {
                $employee = Employee::whereKey($data['employee_id'])->lockForUpdate()->firstOrFail();
                if ($employee->status !== 'ACTIVE') {
                    throw ValidationException::withMessages(['employee_id' => 'Nhân viên được giao mới phải đang hoạt động.']);
                }
            }
            if (! empty($data['event_schedule_id']) && (int) $data['event_schedule_id'] !== (int) $task->event_schedule_id) {
                $schedule = EventSchedule::where('event_id', $event->id)->whereKey($data['event_schedule_id'])->lockForUpdate()->first();
                if (! $schedule || $schedule->status === 'CANCELLED') {
                    throw ValidationException::withMessages(['event_schedule_id' => 'Không thể chọn lịch trình đã hủy.']);
                }
            }
            $fields = ['name', 'code', 'description', 'notes', 'employee_id', 'event_schedule_id', 'department_id', 'status', 'priority', 'starts_at', 'due_at'];
            $before = $task->exists ? $task->only($fields) : [];
            if (array_key_exists('employee_id', $data) && (string) $data['employee_id'] !== (string) $task->employee_id) {
                $task->assigned_by = $actor->id;
            }
            foreach (['starts_at', 'due_at'] as $key) {
                if (! empty($data[$key])) {
                    $data[$key] = Carbon::parse($data[$key])->utc();
                }
            }
            $created = ! $task->exists;
            $task->fill($data)->save();
            $this->audit($actor, $task, $created ? 'task.created' : 'task.updated', ['before' => $before, 'after' => $task->only($fields)]);

            return $task;
        }, 3);
    }

    public function status(EventTask $task, string $status, ?string $notes, User $actor, bool $personal = false): void
    {
        DB::transaction(function () use ($task, $status, $notes, $actor, $personal): void {
            $task = EventTask::whereKey($task->id)->lockForUpdate()->firstOrFail();
            if ($personal && ($task->status === 'CANCELLED' || ! Employee::whereKey($task->employee_id)->where('user_id', $actor->id)->exists())) {
                abort(403);
            }
            if ($personal && (! $actor->hasPermissionScope('my-tasks.view', 'SELF') || ! $actor->hasPermissionScope('my-tasks.status', 'SELF'))) {
                abort(403);
            }
            if (! $personal) {
                $visibility = app(WorkVisibility::class);
                $permission = $status === 'CANCELLED' ? 'event-tasks.cancel' : 'event-tasks.status';
                abort_unless($visibility->tasks($actor)->whereKey($task->id)->exists() && $visibility->tasks($actor, $permission)->whereKey($task->id)->exists(), 403);
            }
            if ($task->status === $status) {
                throw ValidationException::withMessages(['status' => 'Công việc đã ở trạng thái này.']);
            }
            $before = $task->status;
            $task->update(['status' => $status, 'completed_at' => $status === 'COMPLETED' ? now() : null]);
            $task->statusHistory()->create(['user_id' => $actor->id, 'previous_status' => $before, 'status' => $status, 'notes' => $notes]);
            $this->audit($actor, $task, 'task.status_changed', ['before' => ['status' => $before], 'after' => ['status' => $status], 'reason' => $notes]);
        }, 3);
    }

    private function audit(User $actor, EventTask $task, string $action, array $changes): void
    {
        AuditLog::create(['user_id' => $actor->id, 'action' => $action, 'subject_type' => EventTask::class, 'subject_id' => $task->id, 'changes' => $changes, 'ip_address' => request()->ip()]);
    }
}
