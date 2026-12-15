<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveEventTaskRequest;
use App\Models\AuditLog;
use App\Models\Event;
use App\Models\EventTask;
use App\Services\EmployeeVisibility;
use App\Services\TaskService;
use App\Services\WorkActivity;
use App\Services\WorkVisibility;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class EventTaskController extends Controller
{
    public function show(Request $request, Event $event, EventTask $task, WorkVisibility $visibility): JsonResponse
    {
        abort_unless($task->event_id === $event->id && $visibility->tasks($request->user())->whereKey($task->id)->exists(), 403);
        if ($request->user()->hasPermissionScope('employees.view', 'ALL')) {
            $task->load('employee:id,name');
        } else {
            $task->makeHidden('employee_id');
        }
        if (! $request->user()->hasPermissionScope('departments.view', 'ALL')) {
            $task->makeHidden('department_id');
        }
        if (! $request->user()->hasPermissionScope('users.view', 'ALL')) {
            $task->makeHidden('assigned_by');
        }

        return response()->json($task);
    }

    public function activity(Request $request, Event $event, EventTask $task, WorkVisibility $visibility): JsonResponse
    {
        abort_unless($task->event_id === $event->id && $visibility->tasks($request->user())->whereKey($task->id)->exists() && $visibility->tasks($request->user(), 'event-tasks.view-activity')->whereKey($task->id)->exists(), 403);
        $query = $task->statusHistory()->orderByDesc('id');
        if ($request->user()->hasPermissionScope('users.view', 'ALL')) {
            $query->with('user:id,name');
        }
        $history = $query->paginate(15);
        if (! $request->user()->hasPermissionScope('users.view', 'ALL')) {
            $history->getCollection()->makeHidden('user_id');
        }
        $logs = AuditLog::where('subject_type', EventTask::class)->where('subject_id', $task->id)->orderByDesc('id');
        if ($request->user()->hasPermissionScope('users.view', 'ALL')) {
            $logs->with('user:id,name');
        }
        $logs = $logs->paginate(15)->through(fn (AuditLog $log) => app(WorkActivity::class)->present($log, $request->user(), $event->id));

        return response()->json(['history' => $history, 'audit' => $logs]);
    }

    public function index(Request $request, WorkVisibility $visibility): JsonResponse
    {
        $filters = $request->validate(['search' => ['nullable', 'string', 'max:255'], 'event_id' => ['nullable', 'integer'], 'event_schedule_id' => ['nullable', 'integer'], 'employee_id' => ['nullable', 'integer'], 'department_id' => ['nullable', 'integer'], 'overdue' => ['nullable', 'boolean'], 'status' => ['nullable', Rule::in(['TODO', 'IN_PROGRESS', 'BLOCKED', 'COMPLETED', 'CANCELLED'])], 'priority' => ['nullable', Rule::in(['LOW', 'NORMAL', 'HIGH', 'URGENT'])], 'per_page' => ['nullable', 'integer', 'min:1', 'max:100']]);
        abort_if(! empty($filters['employee_id']) && ! app(EmployeeVisibility::class)->query($request->user())->whereKey($filters['employee_id'])->exists(), 403);
        abort_if(! empty($filters['department_id']) && ! $request->user()->hasPermissionScope('departments.view', 'ALL'), 403);
        $query = $visibility->tasks($request->user())->with('event:id,name,code')->when($filters['search'] ?? null, fn ($q, $v) => $q->where(fn ($q) => $q->where('name', 'like', '%'.$v.'%')->orWhere('code', 'like', '%'.$v.'%')))->when($filters['event_id'] ?? null, fn ($q, $v) => $q->where('event_id', $v))->when($filters['status'] ?? null, fn ($q, $v) => $q->where('status', $v))->when($filters['priority'] ?? null, fn ($q, $v) => $q->where('priority', $v))->orderByDesc('id');
        $query->when($filters['employee_id'] ?? null, fn ($q, $v) => $q->where('employee_id', $v))
            ->when($filters['department_id'] ?? null, fn ($q, $v) => $q->where('department_id', $v))
            ->when($filters['event_schedule_id'] ?? null, fn ($q, $v) => $q->where('event_schedule_id', $v))
            ->when($filters['overdue'] ?? false, fn ($q) => $q->where('due_at', '<', now())->whereNotIn('status', ['COMPLETED', 'CANCELLED']));
        if ($request->user()->hasPermissionScope('employees.view', 'ALL')) {
            $query->with('employee:id,name');
        }
        $tasks = $query->paginate($filters['per_page'] ?? 15);
        $ids = $tasks->getCollection()->modelKeys();
        $updateIds = $visibility->tasks($request->user(), 'event-tasks.update')->whereKey($ids)->pluck('id')->all();
        $statusIds = $visibility->tasks($request->user(), 'event-tasks.status')->whereKey($ids)->pluck('id')->all();
        $cancelIds = $visibility->tasks($request->user(), 'event-tasks.cancel')->whereKey($ids)->pluck('id')->all();
        $activityIds = $visibility->tasks($request->user(), 'event-tasks.view-activity')->whereKey($ids)->pluck('id')->all();
        $tasks->getCollection()->each(fn ($task) => $task->setAttribute('abilities', ['update' => in_array($task->id, $updateIds, true), 'status' => in_array($task->id, $statusIds, true), 'cancel' => in_array($task->id, $cancelIds, true), 'activity' => in_array($task->id, $activityIds, true)]));
        if (! $request->user()->hasPermissionScope('employees.view', 'ALL')) {
            $tasks->getCollection()->makeHidden('employee_id');
        }
        if (! $request->user()->hasPermissionScope('departments.view', 'ALL')) {
            $tasks->getCollection()->makeHidden('department_id');
        }
        if (! $request->user()->hasPermissionScope('users.view', 'ALL')) {
            $tasks->getCollection()->makeHidden('assigned_by');
        }

        return response()->json($tasks);
    }

    public function store(SaveEventTaskRequest $request, Event $event, TaskService $service): JsonResponse
    {
        return response()->json($this->redact($request, $service->save($event, null, $request->validated(), $request->user())), 201);
    }

    public function update(SaveEventTaskRequest $request, Event $event, EventTask $task, TaskService $service, WorkVisibility $visibility): JsonResponse
    {
        abort_unless($task->event_id === $event->id && $visibility->tasks($request->user())->whereKey($task->id)->exists() && $visibility->tasks($request->user(), 'event-tasks.update')->whereKey($task->id)->exists(), 403);

        return response()->json($this->redact($request, $service->save($event, $task, $request->validated(), $request->user())));
    }

    public function status(Request $request, Event $event, EventTask $task, TaskService $service, WorkVisibility $visibility): JsonResponse
    {
        $data = $request->validate(['status' => ['required', Rule::in(['TODO', 'IN_PROGRESS', 'BLOCKED', 'COMPLETED', 'CANCELLED'])], 'notes' => ['nullable', 'string', 'max:2000']]);
        $permission = $data['status'] === 'CANCELLED' ? 'event-tasks.cancel' : 'event-tasks.status';
        abort_unless($task->event_id === $event->id && $visibility->tasks($request->user())->whereKey($task->id)->exists() && $visibility->tasks($request->user(), $permission)->whereKey($task->id)->exists(), 403);
        $service->status($task, $data['status'], $data['notes'] ?? null, $request->user());

        return response()->json(['status' => $data['status']]);
    }

    public function mine(Request $request): JsonResponse
    {
        abort_unless($request->user()->hasPermissionScope('my-tasks.view', 'SELF') || $request->user()->hasPermissionScope('my-tasks.view', 'ALL'), 403);
        $filters = $request->validate(['search' => ['nullable', 'string', 'max:255'], 'status' => ['nullable', Rule::in(['TODO', 'IN_PROGRESS', 'BLOCKED', 'COMPLETED', 'CANCELLED'])], 'priority' => ['nullable', Rule::in(['LOW', 'NORMAL', 'HIGH', 'URGENT'])], 'overdue' => ['nullable', 'boolean'], 'event_id' => ['nullable', 'integer'], 'per_page' => ['nullable', 'integer', 'min:1', 'max:100']]);
        $employeeId = $request->user()->employee()->value('id');
        $query = EventTask::query()->where('employee_id', $employeeId ?: 0)
            ->when($filters['search'] ?? null, fn ($q, $s) => $q->where(fn ($q) => $q->where('name', 'like', '%'.$s.'%')->orWhere('code', 'like', '%'.$s.'%')))
            ->when($filters['status'] ?? null, fn ($q, $v) => $q->where('status', $v))
            ->when($filters['priority'] ?? null, fn ($q, $v) => $q->where('priority', $v))
            ->when($filters['event_id'] ?? null, fn ($q, $v) => $q->where('event_id', $v))
            ->when($filters['overdue'] ?? false, fn ($q) => $q->where('due_at', '<', now())->whereNotIn('status', ['COMPLETED', 'CANCELLED']))
            ->orderByDesc('id');
        $tasks = $query->paginate($filters['per_page'] ?? 15);
        if (! $request->user()->hasPermissionScope('users.view', 'ALL')) {
            $tasks->getCollection()->makeHidden('assigned_by');
        }
        if (! $request->user()->hasPermissionScope('departments.view', 'ALL')) {
            $tasks->getCollection()->makeHidden('department_id');
        }

        return response()->json($tasks);
    }

    public function myStatus(Request $request, EventTask $task, TaskService $service): JsonResponse
    {
        abort_unless($request->user()->hasPermissionScope('my-tasks.status', 'SELF') || $request->user()->hasPermissionScope('my-tasks.status', 'ALL'), 403);
        abort_unless($request->user()->hasPermissionScope('my-tasks.view', 'SELF'), 403);
        $employeeId = $request->user()->employee()->value('id');
        abort_unless($employeeId && $task->employee_id === $employeeId, 403);
        abort_if($task->status === 'CANCELLED', 403, 'Công việc đã hủy không thể cập nhật từ không gian cá nhân.');
        $data = $request->validate(['status' => ['required', Rule::in(['TODO', 'IN_PROGRESS', 'BLOCKED', 'COMPLETED'])], 'notes' => ['nullable', 'string', 'max:2000']]);
        $service->status($task, $data['status'], $data['notes'] ?? null, $request->user(), true);

        return response()->json(['status' => $data['status']]);
    }

    private function redact(Request $request, EventTask $task): EventTask
    {
        if (! $request->user()->hasPermissionScope('employees.view', 'ALL')) {
            $task->makeHidden('employee_id');
        }
        if (! $request->user()->hasPermissionScope('departments.view', 'ALL')) {
            $task->makeHidden('department_id');
        }
        if (! $request->user()->hasPermissionScope('users.view', 'ALL')) {
            $task->makeHidden('assigned_by');
        }

        return $task;
    }
}
