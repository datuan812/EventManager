<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveEventAssignmentRequest;
use App\Models\AuditLog;
use App\Models\Employee;
use App\Models\Event;
use App\Models\EventAssignment;
use App\Models\EventTask;
use App\Models\ScheduleAssignment;
use App\Services\AssignmentService;
use App\Services\WorkActivity;
use App\Services\WorkVisibility;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class EventAssignmentController extends Controller
{
    public function existing(Request $request, Event $event, WorkVisibility $visibility): JsonResponse
    {
        abort_unless($request->user()->hasPermissionScope('employees.view', 'ALL') && $request->user()->can('view', $event), 403);
        $data = $request->validate(['employee_ids' => ['required', 'array', 'max:100'], 'employee_ids.*' => ['integer'], 'event_schedule_id' => ['nullable', 'integer']]);
        $ids = $visibility->assignments($request->user())->where('event_id', $event->id)->where('status', 'ACTIVE')->whereIn('employee_id', $data['employee_ids'])
            ->when($data['event_schedule_id'] ?? null, fn ($q, $id) => $q->whereHas('schedules', fn ($q) => $q->where('event_schedule_id', $id)->where('status', 'ACTIVE')))
            ->when(empty($data['event_schedule_id']), fn ($q) => $q->where('has_event_assignment', true))
            ->pluck('employee_id');

        return response()->json(['employee_ids' => $ids]);
    }

    public function update(Request $request, Event $event, EventAssignment $assignment, AssignmentService $service, WorkVisibility $visibility): JsonResponse
    {
        abort_unless($assignment->event_id === $event->id && $visibility->assignments($request->user())->whereKey($assignment->id)->exists() && $visibility->assignments($request->user(), 'event-assignments.update')->whereKey($assignment->id)->exists(), 403);
        if ($request->has('event_location_id')) {
            abort_unless($request->user()->hasPermissionScope('venues.view', 'ALL'), 403);
        }
        $data = $request->validate(['starts_at' => ['required', 'date'], 'ends_at' => ['required', 'date', 'after:starts_at'], 'role_name' => ['nullable', 'string', 'max:255'], 'notes' => ['nullable', 'string'], 'event_location_id' => ['sometimes', 'nullable', 'integer', Rule::exists('event_locations', 'id')->where('event_id', $event->id)], 'accept_conflicts' => ['sometimes', 'boolean']]);
        $service->update($assignment, null, $data, $request->user());

        return response()->json(['message' => 'Đã cập nhật phân công.']);
    }

    public function updateSchedule(Request $request, Event $event, EventAssignment $assignment, ScheduleAssignment $scheduleAssignment, AssignmentService $service, WorkVisibility $visibility): JsonResponse
    {
        abort_unless($assignment->event_id === $event->id && $scheduleAssignment->event_assignment_id === $assignment->id && $visibility->assignments($request->user())->whereKey($assignment->id)->exists() && $visibility->assignments($request->user(), 'event-assignments.update')->whereKey($assignment->id)->exists(), 403);
        $data = $request->validate(['starts_at' => ['required', 'date'], 'ends_at' => ['required', 'date', 'after:starts_at'], 'role_name' => ['nullable', 'string', 'max:255'], 'notes' => ['nullable', 'string'], 'accept_conflicts' => ['sometimes', 'boolean']]);
        $service->update($assignment, $scheduleAssignment, $data, $request->user());

        return response()->json(['message' => 'Đã cập nhật phân công lịch trình.']);
    }

    public function cancelSchedule(Request $request, Event $event, EventAssignment $assignment, ScheduleAssignment $scheduleAssignment, AssignmentService $service, WorkVisibility $visibility): JsonResponse
    {
        abort_unless($assignment->event_id === $event->id && $scheduleAssignment->event_assignment_id === $assignment->id && $visibility->assignments($request->user())->whereKey($assignment->id)->exists() && $visibility->assignments($request->user(), 'event-assignments.cancel')->whereKey($assignment->id)->exists(), 403);
        $service->cancelSchedule($assignment, $scheduleAssignment, $request->user());

        return response()->json(['status' => 'CANCELLED']);
    }

    public function activity(Request $request, Event $event, EventAssignment $assignment, WorkVisibility $visibility): JsonResponse
    {
        abort_unless($assignment->event_id === $event->id && $visibility->assignments($request->user())->whereKey($assignment->id)->exists(), 403);
        $query = AuditLog::where('subject_type', EventAssignment::class)->where('subject_id', $assignment->id)->orderByDesc('id');
        if ($request->user()->hasPermissionScope('users.view', 'ALL')) {
            $query->with('user:id,name');
        }
        $logs = $query->paginate(15);
        $logs->through(fn (AuditLog $log) => app(WorkActivity::class)->present($log, $request->user(), $event->id));

        return response()->json($logs);
    }

    public function mine(Request $request): JsonResponse
    {
        abort_unless($request->user()->hasPermissionScope('my-schedule.view', 'SELF'), 403);
        $data = $request->validate(['from' => ['required', 'date'], 'to' => ['required', 'date', 'after:from']]);
        $from = Carbon::parse($data['from'])->utc();
        $to = Carbon::parse($data['to'])->utc();
        abort_if($from->diffInDays($to) > 62, 422);
        $employeeId = $request->user()->employee()->value('id');
        $assignments = EventAssignment::where('employee_id', $employeeId ?: 0)->where('status', 'ACTIVE')
            ->whereHas('event', fn ($q) => $q->where(fn ($q) => $q->where('status', '!=', 'CANCELLED')->orWhereNull('status')))
            ->where(function ($q) use ($from, $to): void {
                $q->whereHas('schedules', fn ($q) => $q->where('status', 'ACTIVE')->whereHas('schedule', fn ($q) => $q->where('status', '!=', 'CANCELLED'))->where('starts_at', '<', $to)->where('ends_at', '>', $from))
                    ->orWhere(fn ($q) => $q->where('has_event_assignment', true)->where('starts_at', '<', $to)->where('ends_at', '>', $from));
            })
            ->with(['event:id,name,status', 'schedules' => fn ($q) => $q->where('status', 'ACTIVE')->whereHas('schedule', fn ($q) => $q->where('status', '!=', 'CANCELLED'))->where('starts_at', '<', $to)->where('ends_at', '>', $from)->with('schedule:id,event_id,event_location_id,name,status')])
            ->limit(201)->get();
        $truncated = $assignments->count() > 200;
        if ($truncated) {
            $assignments->pop();
        }
        if ($request->user()->hasPermissionScope('venues.view', 'ALL')) {
            $assignments->load(['eventLocation.venue:id,name,address', 'schedules.schedule.eventLocation.venue:id,name,address']);
        }
        if ($request->user()->hasPermissionScope('employees.view', 'ALL')) {
            $assignments->load('event.managers:id,name');
        }
        $assignments->each(function ($assignment) use ($request): void {
            $assignment->makeHidden(['employee_id', 'assigned_by', 'department_id', 'position_id', 'notes']);
            if (! $request->user()->hasPermissionScope('venues.view', 'ALL')) {
                $assignment->makeHidden('event_location_id');
                $assignment->schedules->each(fn ($child) => $child->schedule?->makeHidden('event_location_id'));
            }
            $assignment->schedules->makeHidden('assigned_by');
        });

        $tasks = collect();
        if ($request->user()->hasPermissionScope('my-tasks.view', 'SELF')) {
            $tasks = EventTask::where('employee_id', $employeeId ?: 0)->whereNotIn('status', ['CANCELLED'])->whereNotNull('due_at')
                ->whereHas('event', fn ($q) => $q->where(fn ($q) => $q->where('status', '!=', 'CANCELLED')->orWhereNull('status')))
                ->where('due_at', '>=', $from)->where('due_at', '<', $to)->orderBy('due_at')->limit(201)->get(['id', 'name', 'status', 'priority', 'due_at']);
            if ($tasks->count() > 200) {
                $truncated = true;
                $tasks->pop();
            }
        }

        return response()->json(['assignments' => $assignments, 'tasks' => $tasks, 'truncated' => $truncated]);
    }

    public function index(Request $request, WorkVisibility $visibility): JsonResponse
    {
        $filters = $request->validate(['search' => ['nullable', 'string', 'max:255'], 'event_id' => ['nullable', 'integer'], 'employee_id' => ['nullable', 'integer'], 'department_id' => ['nullable', 'integer'], 'position_id' => ['nullable', 'integer'], 'from' => ['nullable', 'date'], 'to' => ['nullable', 'date', Rule::when($request->filled('from'), ['after:from'])], 'status' => ['nullable', 'in:ACTIVE,CANCELLED'], 'per_page' => ['nullable', 'integer', 'min:1', 'max:100']]);
        abort_unless($request->user()->can('viewAny', Employee::class), 403);
        abort_if(! empty($filters['department_id']) && ! $request->user()->hasPermissionScope('departments.view', 'ALL'), 403);
        abort_if(! empty($filters['position_id']) && ! $request->user()->hasPermissionScope('positions.view', 'ALL'), 403);
        $query = $visibility->assignments($request->user())->with(['employee:id,name,code,status', 'event:id,name,code', 'schedules.schedule:id,event_id,name,status'])->when($filters['event_id'] ?? null, fn ($q, $v) => $q->where('event_id', $v))->when($filters['employee_id'] ?? null, fn ($q, $v) => $q->where('employee_id', $v))->when($filters['status'] ?? null, fn ($q, $v) => $q->where('status', $v))->orderByDesc('id');
        if ($request->user()->hasPermissionScope('departments.view', 'ALL')) {
            $query->with('department:id,name');
        }
        if ($request->user()->hasPermissionScope('positions.view', 'ALL')) {
            $query->with('position:id,name');
        }
        if ($request->user()->hasPermissionScope('venues.view', 'ALL')) {
            $query->with('eventLocation.venue:id,name,address');
        }
        if ($request->user()->hasPermissionScope('users.view', 'ALL')) {
            $query->with('assigner:id,name');
        }

        $query->when($filters['search'] ?? null, fn ($q, $s) => $q->whereHas('employee', fn ($q) => $q->where(fn ($q) => $q->where('name', 'like', '%'.$s.'%')->orWhere('code', 'like', '%'.$s.'%'))))
            ->when($filters['department_id'] ?? null, fn ($q, $id) => $q->where('department_id', $id))
            ->when($filters['position_id'] ?? null, fn ($q, $id) => $q->where('position_id', $id))
            ->when($filters['from'] ?? null, fn ($q, $value) => $q->where('ends_at', '>', Carbon::parse($value)->utc()))
            ->when($filters['to'] ?? null, fn ($q, $value) => $q->where('starts_at', '<', Carbon::parse($value)->utc()));
        $assignments = $query->paginate($filters['per_page'] ?? 15);
        $ids = $assignments->getCollection()->modelKeys();
        $updateIds = $visibility->assignments($request->user(), 'event-assignments.update')->whereKey($ids)->pluck('id')->all();
        $cancelIds = $visibility->assignments($request->user(), 'event-assignments.cancel')->whereKey($ids)->pluck('id')->all();
        $assignments->getCollection()->each(fn ($assignment) => $assignment->setAttribute('abilities', ['update' => in_array($assignment->id, $updateIds, true), 'cancel' => in_array($assignment->id, $cancelIds, true)]));
        $assignments->getCollection()->each(function (EventAssignment $assignment) use ($request): void {
            if (! $request->user()->hasPermissionScope('departments.view', 'ALL')) {
                $assignment->makeHidden('department_id');
            }
            if (! $request->user()->hasPermissionScope('positions.view', 'ALL')) {
                $assignment->makeHidden('position_id');
            }
            if (! $request->user()->hasPermissionScope('venues.view', 'ALL')) {
                $assignment->makeHidden('event_location_id');
            }
            if (! $request->user()->hasPermissionScope('users.view', 'ALL')) {
                $assignment->makeHidden('assigned_by');
                $assignment->schedules->makeHidden('assigned_by');
            }
        });

        return response()->json($assignments);
    }

    public function store(SaveEventAssignmentRequest $request, Event $event, AssignmentService $service): JsonResponse
    {
        return response()->json($service->createBatch($event, $request->validated(), $request->user()), 201);
    }

    public function cancel(Request $request, Event $event, EventAssignment $assignment, AssignmentService $service, WorkVisibility $visibility): JsonResponse
    {
        abort_unless($assignment->event_id === $event->id && $visibility->assignments($request->user())->whereKey($assignment->id)->exists() && $visibility->assignments($request->user(), 'event-assignments.cancel')->whereKey($assignment->id)->exists(), 403);
        $service->cancel($assignment, $request->user());

        return response()->json(['status' => 'CANCELLED']);
    }
}
