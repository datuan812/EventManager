<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Employee;
use App\Models\Event;
use App\Models\EventAssignment;
use App\Models\EventSchedule;
use App\Models\ScheduleAssignment;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AssignmentService
{
    public function createBatch(Event $event, array $data, User $actor): array
    {
        return DB::transaction(function () use ($event, $data, $actor): array {
            $event = Event::whereKey($event->id)->lockForUpdate()->firstOrFail();
            abort_unless($actor->hasPermissionScope('employees.view', 'ALL') && app(WorkVisibility::class)->canEvent($actor, $event, 'event-assignments.create'), 403);
            if ($event->status === 'CANCELLED') {
                throw ValidationException::withMessages(['event' => 'Không thể phân công vào sự kiện đã hủy.']);
            }
            $ids = $data['employee_ids'];
            sort($ids);
            $employees = Employee::whereIn('id', $ids)->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            if ($employees->count() !== count($ids) || $employees->contains(fn ($e) => $e->status !== 'ACTIVE')) {
                throw ValidationException::withMessages(['employee_ids' => 'Tất cả nhân viên phải đang hoạt động.']);
            }
            $schedule = ! empty($data['event_schedule_id']) ? EventSchedule::where('event_id', $event->id)->whereKey($data['event_schedule_id'])->lockForUpdate()->firstOrFail() : null;
            if ($schedule && $schedule->status === 'CANCELLED') {
                throw ValidationException::withMessages(['event_schedule_id' => 'Lịch trình đã hủy.']);
            }
            if (array_key_exists('event_location_id', $data) && ! $actor->hasPermissionScope('venues.view', 'ALL')) {
                abort(403);
            }
            $start = Carbon::parse($data['starts_at'])->utc();
            $end = Carbon::parse($data['ends_at'])->utc();
            $conflicts = $this->conflicts($ids, $start, $end, $event->id, $schedule?->id);
            if ($conflicts && ! ($data['accept_conflicts'] ?? false)) {
                throw ValidationException::withMessages(['conflicts' => 'Có nhân viên bị trùng lịch dự kiến. Hãy xác nhận nếu vẫn muốn tiếp tục.']);
            }
            $created = [];
            foreach ($ids as $id) {
                $employee = $employees[$id];
                $assignment = EventAssignment::where('event_id', $event->id)->where('employee_id', $id)->lockForUpdate()->first();
                $fields = ['employee_id', 'event_location_id', 'role_name', 'status', 'starts_at', 'ends_at', 'notes'];
                $before = $assignment?->only($fields) ?? [];
                if (! $schedule && $assignment && $assignment->status === 'ACTIVE' && $assignment->has_event_assignment) {
                    throw ValidationException::withMessages(['employee_ids' => 'Có nhân viên đã được phân công sự kiện.']);
                }
                if (! $assignment) {
                    $assignment = EventAssignment::create(['event_id' => $event->id, 'employee_id' => $id, 'department_id' => $employee->department_id, 'position_id' => $employee->position_id, 'assigned_by' => $actor->id, 'event_location_id' => $data['event_location_id'] ?? null, 'role_name' => $data['role_name'] ?? null, 'status' => 'ACTIVE', 'has_event_assignment' => ! $schedule, 'starts_at' => $start, 'ends_at' => $end, 'notes' => $data['notes'] ?? null]);
                } elseif ($assignment->status !== 'ACTIVE') {
                    $assignment->update(['status' => 'ACTIVE', 'has_event_assignment' => ! $schedule, 'assigned_by' => $actor->id, 'starts_at' => $start, 'ends_at' => $end, 'role_name' => $data['role_name'] ?? null, 'notes' => $data['notes'] ?? null]);
                } elseif (! $schedule) {
                    $assignment->update(['has_event_assignment' => true, 'assigned_by' => $actor->id, 'starts_at' => $start, 'ends_at' => $end, 'role_name' => $data['role_name'] ?? null, 'notes' => $data['notes'] ?? null]);
                }
                if (! $schedule && array_key_exists('event_location_id', $data)) {
                    $assignment->update(['event_location_id' => $data['event_location_id']]);
                }
                if ($schedule) {
                    $child = ScheduleAssignment::where('event_assignment_id', $assignment->id)->where('event_schedule_id', $schedule->id)->lockForUpdate()->first();
                    $before = $child?->only(['event_schedule_id', 'role_name', 'status', 'starts_at', 'ends_at', 'notes']) ?? [];
                    if ($child && $child->status === 'ACTIVE') {
                        throw ValidationException::withMessages(['employee_ids' => 'Có nhân viên đã được phân công lịch trình này.']);
                    }
                    if (! $child) {
                        $child = new ScheduleAssignment(['event_id' => $event->id, 'event_assignment_id' => $assignment->id, 'event_schedule_id' => $schedule->id]);
                    }
                    $child->fill(['assigned_by' => $actor->id, 'role_name' => $data['role_name'] ?? null, 'status' => 'ACTIVE', 'starts_at' => $start, 'ends_at' => $end, 'notes' => $data['notes'] ?? null])->save();
                }
                $after = $schedule ? $child->only(['event_schedule_id', 'role_name', 'status', 'starts_at', 'ends_at', 'notes']) : $assignment->only($fields);
                $this->audit($actor, $assignment, 'assignment.created', ['event_schedule_id' => $schedule?->id, 'before' => $before, 'after' => $after]);
                $created[] = $assignment->id;
            }

            return ['ids' => $created, 'conflicts' => $conflicts];
        }, 3);
    }

    private function conflicts(array $employeeIds, Carbon $start, Carbon $end, int $eventId, ?int $scheduleId): bool
    {
        $activeEvent = fn ($q) => $q->where(fn ($q) => $q->where('status', '!=', 'CANCELLED')->orWhereNull('status'));
        $schedules = ScheduleAssignment::where('status', 'ACTIVE')->where('starts_at', '<', $end)->where('ends_at', '>', $start)
            ->whereHas('assignment', fn ($q) => $q->where('status', 'ACTIVE')->whereIn('employee_id', $employeeIds)->whereHas('event', $activeEvent))
            ->whereHas('schedule', fn ($q) => $q->where('status', '!=', 'CANCELLED'))
            ->when($scheduleId, fn ($q) => $q->where(fn ($q) => $q->where('event_id', '!=', $eventId)->orWhere('event_schedule_id', '!=', $scheduleId)), fn ($q) => $q->where('event_id', '!=', $eventId))->exists();
        $events = EventAssignment::whereIn('employee_id', $employeeIds)->where('status', 'ACTIVE')->where('has_event_assignment', true)->where('event_id', '!=', $eventId)->where('starts_at', '<', $end)->where('ends_at', '>', $start)->whereHas('event', $activeEvent)->exists();

        return $schedules || $events;
    }

    public function cancel(EventAssignment $assignment, User $actor): void
    {
        DB::transaction(function () use ($assignment, $actor): void {
            Event::whereKey($assignment->event_id)->lockForUpdate()->firstOrFail();
            $assignment = EventAssignment::whereKey($assignment->id)->lockForUpdate()->firstOrFail();
            $this->authorizeExisting($actor, $assignment, 'event-assignments.cancel');
            $before = $assignment->status;
            $cancelledScheduleIds = $assignment->schedules()->where('status', 'ACTIVE')->pluck('id')->all();
            $assignment->update(['status' => 'CANCELLED']);
            $assignment->schedules()->where('status', 'ACTIVE')->update(['status' => 'CANCELLED']);
            $this->audit($actor, $assignment, 'assignment.cancelled', ['before' => ['status' => $before], 'after' => ['status' => 'CANCELLED'], 'schedule_assignment_ids' => $cancelledScheduleIds]);
        }, 3);
    }

    public function update(EventAssignment $assignment, ?ScheduleAssignment $schedule, array $data, User $actor): void
    {
        DB::transaction(function () use ($assignment, $schedule, $data, $actor): void {
            $event = Event::whereKey($assignment->event_id)->lockForUpdate()->firstOrFail();
            if ($event->status === 'CANCELLED') {
                throw ValidationException::withMessages(['event' => 'Không thể sửa phân công của sự kiện đã hủy.']);
            }
            $assignment = EventAssignment::whereKey($assignment->id)->lockForUpdate()->firstOrFail();
            $this->authorizeExisting($actor, $assignment, 'event-assignments.update');
            Employee::whereKey($assignment->employee_id)->lockForUpdate()->firstOrFail();
            if ($schedule) {
                $schedule = $assignment->schedules()->whereKey($schedule->id)->lockForUpdate()->firstOrFail();
            } elseif (! $assignment->has_event_assignment) {
                throw ValidationException::withMessages(['assignment' => 'Bản ghi này chỉ có phân công theo lịch trình.']);
            }
            $start = Carbon::parse($data['starts_at'])->utc();
            $end = Carbon::parse($data['ends_at'])->utc();
            if ($this->conflicts([$assignment->employee_id], $start, $end, $event->id, $schedule?->event_schedule_id) && ! ($data['accept_conflicts'] ?? false)) {
                throw ValidationException::withMessages(['conflicts' => 'Có nhân viên bị trùng lịch dự kiến. Hãy xác nhận nếu vẫn muốn tiếp tục.']);
            }
            $target = $schedule ?? $assignment;
            $fields = ['starts_at', 'ends_at', 'role_name', 'notes'];
            if (! $schedule && array_key_exists('event_location_id', $data)) {
                abort_unless($actor->hasPermissionScope('venues.view', 'ALL'), 403);
                $fields[] = 'event_location_id';
            }
            $before = $target->only($fields);
            $changes = ['starts_at' => $start, 'ends_at' => $end, 'role_name' => $data['role_name'] ?? null, 'notes' => $data['notes'] ?? null];
            if (! $schedule && array_key_exists('event_location_id', $data)) {
                $changes['event_location_id'] = $data['event_location_id'];
            }
            $target->update($changes);
            $this->audit($actor, $assignment, 'assignment.updated', ['event_schedule_id' => $schedule?->event_schedule_id, 'schedule_assignment_id' => $schedule?->id, 'before' => $before, 'after' => $target->only($fields)]);
        }, 3);
    }

    public function cancelSchedule(EventAssignment $assignment, ScheduleAssignment $schedule, User $actor): void
    {
        DB::transaction(function () use ($assignment, $schedule, $actor): void {
            Event::whereKey($assignment->event_id)->lockForUpdate()->firstOrFail();
            $assignment = EventAssignment::whereKey($assignment->id)->lockForUpdate()->firstOrFail();
            $this->authorizeExisting($actor, $assignment, 'event-assignments.cancel');
            $schedule = $assignment->schedules()->whereKey($schedule->id)->lockForUpdate()->firstOrFail();
            $before = $schedule->status;
            $schedule->update(['status' => 'CANCELLED']);
            $this->audit($actor, $assignment, 'assignment.schedule_cancelled', ['event_schedule_id' => $schedule->event_schedule_id, 'before' => ['status' => $before], 'after' => ['status' => 'CANCELLED']]);
        }, 3);
    }

    private function audit(User $actor, EventAssignment $assignment, string $action, array $changes): void
    {
        AuditLog::create(['user_id' => $actor->id, 'action' => $action, 'subject_type' => EventAssignment::class, 'subject_id' => $assignment->id, 'changes' => $changes, 'ip_address' => request()->ip()]);
    }

    private function authorizeExisting(User $actor, EventAssignment $assignment, string $permission): void
    {
        $visibility = app(WorkVisibility::class);
        abort_unless($visibility->assignments($actor)->whereKey($assignment->id)->exists()
            && $visibility->assignments($actor, $permission)->whereKey($assignment->id)->exists(), 403);
    }
}
