<?php

namespace App\Http\Controllers;

use App\Enums\EventStatus;
use App\Http\Requests\SaveEventRequest;
use App\Models\AuditLog;
use App\Models\Employee;
use App\Models\Event;
use App\Models\EventLocation;
use App\Models\EventSchedule;
use App\Services\EventManagementService;
use App\Services\EventVisibility;
use App\Services\WorkVisibility;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class EventController extends Controller
{
    public function workSummary(Request $request, Event $event, WorkVisibility $visibility): JsonResponse
    {
        Gate::authorize('view', $event);
        $data = [];
        $permissions = $request->user()->effectivePermissions();
        if (! empty($permissions['event-assignments.view']) && $request->user()->can('viewAny', Employee::class)) {
            $data['employees'] = $visibility->assignments($request->user())->where('event_id', $event->id)->where('status', 'ACTIVE')
                ->where(fn ($q) => $q->where('has_event_assignment', true)->orWhereHas('schedules', fn ($q) => $q->where('status', 'ACTIVE')->whereHas('schedule', fn ($q) => $q->where('status', '!=', 'CANCELLED'))))
                ->count();
        }
        if (! empty($permissions['event-tasks.view'])) {
            $query = $visibility->tasks($request->user())->where('event_id', $event->id);
            $data['total'] = (clone $query)->count();
            foreach (['TODO', 'IN_PROGRESS', 'BLOCKED', 'COMPLETED', 'CANCELLED'] as $status) {
                $data[strtolower($status)] = (clone $query)->where('status', $status)->count();
            }
            $data['overdue'] = (clone $query)->whereNotIn('status', ['COMPLETED', 'CANCELLED'])->where('due_at', '<', now())->count();
            $denominator = $data['total'] - $data['cancelled'];
            $data['completion_percent'] = $denominator ? round($data['completed'] * 100 / $denominator, 1) : 0;
        }

        return response()->json($data);
    }

    public function locations(Request $request, Event $event, EventManagementService $service): JsonResponse
    {
        Gate::authorize('manageLocations', $event);
        abort_unless($request->user()->hasPermissionScope('venues.view', 'ALL'), 403);
        $data = $request->validate(['ids' => ['present', 'array'], 'ids.*' => ['integer', 'distinct', Rule::exists('venues', 'id')->whereNull('deleted_at')]]);
        $service->setRelations($event, $data['ids'], 'venues', $request->user());

        return response()->json(['message' => 'Đã cập nhật địa điểm.']);
    }

    public function managers(Request $request, Event $event, EventManagementService $service): JsonResponse
    {
        Gate::authorize('manageManagers', $event);
        abort_unless($request->user()->hasPermissionScope('employees.view', 'ALL'), 403);
        $data = $request->validate(['ids' => ['present', 'array'], 'ids.*' => ['integer', 'distinct', Rule::exists('employees', 'id')->whereNull('deleted_at')]]);
        $service->setRelations($event, $data['ids'], 'managers', $request->user());

        return response()->json(['message' => 'Đã cập nhật người phụ trách.']);
    }

    public function calendar(Request $request, EventVisibility $visibility): JsonResponse
    {
        Gate::authorize('viewAny', Event::class);
        $data = $request->validate(['from' => ['required', 'date'], 'to' => ['required', 'date', 'after:from'], 'status' => ['nullable', Rule::enum(EventStatus::class)], 'venue_id' => ['nullable', 'integer'], 'manager_id' => ['nullable', 'integer']]);
        $from = Carbon::parse($data['from'])->utc();
        $to = Carbon::parse($data['to'])->utc();
        abort_if($from->diffInDays($to) > 62, 422, 'Khoảng thời gian tối đa là 62 ngày.');
        abort_if(! empty($data['venue_id']) && ! $request->user()->hasPermissionScope('venues.view', 'ALL'), 403);
        abort_if(! empty($data['manager_id']) && ! $request->user()->hasPermissionScope('employees.view', 'ALL'), 403);
        $scope = $visibility->query($request->user())
            ->when($data['status'] ?? null, fn ($q, $v) => $q->where('status', $v))
            ->when($data['venue_id'] ?? null, fn ($q, $v) => $q->whereHas('locations', fn ($q) => $q->where('venue_id', $v)))
            ->when($data['manager_id'] ?? null, fn ($q, $v) => $q->whereHas('managers', fn ($q) => $q->where('employees.id', $v)));
        $events = (clone $scope)->where('starts_at', '<', $to)->where('ends_at', '>', $from)->get(['id', 'name', 'status', 'starts_at', 'ends_at']);
        $schedules = EventSchedule::whereIn('event_id', (clone $scope)->select('events.id'))->where('status', '!=', 'CANCELLED')
            ->when($data['venue_id'] ?? null, fn ($q, $id) => $q->whereHas('eventLocation', fn ($q) => $q->where('venue_id', $id)))
            ->where('starts_at', '<', $to)->where('ends_at', '>', $from)->get(['id', 'event_id', 'name', 'status', 'starts_at', 'ends_at']);

        return response()->json(['events' => $events, 'schedules' => $schedules]);
    }

    public function index(Request $request, EventVisibility $visibility): JsonResponse
    {
        Gate::authorize('viewAny', Event::class);
        $data = $request->validate(['search' => ['nullable', 'string', 'max:255'], 'status' => ['nullable', Rule::enum(EventStatus::class)], 'type' => ['nullable', 'string', 'max:80'], 'customer_id' => ['nullable', 'integer'], 'manager_id' => ['nullable', 'integer'], 'venue_id' => ['nullable', 'integer'], 'from' => ['nullable', 'date'], 'to' => ['nullable', 'date', 'after:from'], 'sort' => ['nullable', Rule::in(['name', 'code', 'starts_at', 'created_at'])], 'direction' => ['nullable', Rule::in(['asc', 'desc'])], 'per_page' => ['nullable', 'integer', 'min:1', 'max:100']]);
        $user = $request->user();
        abort_if(! empty($data['customer_id']) && ! $user->hasPermissionScope('customers.view', 'ALL'), 403);
        abort_if(! empty($data['venue_id']) && ! $user->hasPermissionScope('venues.view', 'ALL'), 403);
        abort_if(! empty($data['manager_id']) && ! $user->hasPermissionScope('employees.view', 'ALL'), 403);
        $query = $visibility->query($user)->when($data['search'] ?? null, fn ($q, $s) => $q->where(fn ($q) => $q->where('name', 'like', '%'.$s.'%')->orWhere('code', 'like', '%'.$s.'%')))
            ->when($data['status'] ?? null, fn ($q, $v) => $q->where('status', $v))->when($data['type'] ?? null, fn ($q, $v) => $q->where('type', $v))
            ->when($data['customer_id'] ?? null, fn ($q, $v) => $q->where('customer_id', $v))
            ->when($data['manager_id'] ?? null, fn ($q, $v) => $q->whereHas('managers', fn ($q) => $q->where('employees.id', $v)))
            ->when($data['venue_id'] ?? null, fn ($q, $v) => $q->whereHas('locations', fn ($q) => $q->where('venue_id', $v)))
            ->when($data['from'] ?? null, fn ($q, $v) => $q->where('ends_at', '>', Carbon::parse($v)->utc()))
            ->when($data['to'] ?? null, fn ($q, $v) => $q->where('starts_at', '<', Carbon::parse($v)->utc()))
            ->orderBy($data['sort'] ?? 'starts_at', $data['direction'] ?? 'desc')->orderBy('id');
        $this->relations($query, $user);
        $events = $query->paginate($data['per_page'] ?? 15)->withQueryString();
        if (! $user->hasPermissionScope('customers.view', 'ALL')) {
            $events->getCollection()->makeHidden(['customer_id', 'customer_contact_id']);
        }
        if (! $user->hasPermissionScope('users.view', 'ALL')) {
            $events->getCollection()->makeHidden('created_by');
        }

        return response()->json($events);
    }

    public function show(Request $request, Event $event): JsonResponse
    {
        Gate::authorize('view', $event);
        $user = $request->user();
        if ($user->hasPermissionScope('customers.view', 'ALL')) {
            $event->load(['customer:id,name,code', 'customerContact:id,customer_id,name,phone,email']);
        } else {
            $event->makeHidden(['customer_id', 'customer_contact_id']);
        }
        if ($user->hasPermissionScope('venues.view', 'ALL')) {
            $event->load('locations.venue:id,name,address,contact_name,phone,status');
        }
        if ($user->hasPermissionScope('employees.view', 'ALL')) {
            $event->load('managers:id,name,phone,email,status');
        }
        if (! $user->hasPermissionScope('users.view', 'ALL')) {
            $event->makeHidden('created_by');
        } else {
            $event->load('creator:id,name');
        }
        $event->setAttribute('abilities', [
            'update' => $user->can('update', $event),
            'status' => $user->can('status', $event),
            'cancel' => $user->can('cancel', $event),
            'manage-locations' => $user->can('manageLocations', $event),
            'manage-schedules' => $user->can('manageSchedules', $event),
            'manage-managers' => $user->can('manageManagers', $event),
            'view-activity' => $user->can('viewActivity', $event),
        ]);

        return response()->json($event);
    }

    public function store(SaveEventRequest $request, EventManagementService $service): JsonResponse
    {
        $event = $service->save(new Event, $request->validated(), $request->user());

        return response()->json(['id' => $event->id], 201);
    }

    public function update(SaveEventRequest $request, Event $event, EventManagementService $service): JsonResponse
    {
        $event = $service->save($event, $request->validated(), $request->user());

        return response()->json(['id' => $event->id]);
    }

    public function status(Request $request, Event $event, EventManagementService $service): JsonResponse
    {
        $data = $request->validate(['status' => ['required', Rule::enum(EventStatus::class)], 'notes' => ['nullable', 'string', 'max:2000', Rule::requiredIf($request->input('status') === 'CANCELLED')]]);
        Gate::authorize($data['status'] === 'CANCELLED' ? 'cancel' : 'status', $event);
        $service->changeStatus($event, $data['status'], $data['notes'] ?? null, $request->user());

        return response()->json(['status' => $data['status']]);
    }

    public function activity(Request $request, Event $event): JsonResponse
    {
        Gate::authorize('viewActivity', $event);
        $query = AuditLog::where('subject_type', Event::class)->where('subject_id', $event->id)->orderByDesc('id');
        if ($request->user()->hasPermissionScope('users.view', 'ALL')) {
            $query->with('user:id,name');
        }
        $logs = $query->paginate(15);
        $logs->getCollection()->each(function (AuditLog $log) use ($request): void {
            $changes = $log->changes ?? [];
            foreach (['before', 'after'] as $key) {
                if (! isset($changes[$key])) {
                    continue;
                }
                if (! $request->user()->hasPermissionScope('customers.view', 'ALL')) {
                    unset($changes[$key]['customer_id'], $changes[$key]['customer_contact_id']);
                }
                if (! $request->user()->hasPermissionScope('venues.view', 'ALL')) {
                    unset($changes[$key]['venue_ids']);
                }
                if (! $request->user()->hasPermissionScope('employees.view', 'ALL')) {
                    unset($changes[$key]['manager_ids']);
                }
            }
            $log->changes = $changes;
        });
        if (! $request->user()->hasPermissionScope('users.view', 'ALL')) {
            $logs->getCollection()->makeHidden(['user_id', 'ip_address']);
        }

        return response()->json($logs);
    }

    public function statusHistory(Request $request, Event $event): JsonResponse
    {
        Gate::authorize('viewActivity', $event);
        $query = $event->statusHistory()->orderByDesc('id');
        if ($request->user()->hasPermissionScope('users.view', 'ALL')) {
            $query->with('user:id,name');
        }
        $history = $query->paginate(15);
        if (! $request->user()->hasPermissionScope('users.view', 'ALL')) {
            $history->getCollection()->makeHidden('user_id');
        }

        return response()->json($history);
    }

    public function conflicts(Request $request): JsonResponse
    {
        $event = $request->route('event');
        if ($event) {
            abort_unless($request->user()->can('update', $event)
                || ($request->filled('venue_ids') && $request->user()->can('manageLocations', $event))
                || ($request->filled('manager_ids') && $request->user()->can('manageManagers', $event)), 403);
        } else {
            Gate::authorize('create', Event::class);
        }
        $data = $request->validate(['starts_at' => ['required', 'date'], 'ends_at' => ['required', 'date', 'after:starts_at'], 'venue_ids' => ['array'], 'venue_ids.*' => ['integer'], 'manager_ids' => ['array'], 'manager_ids.*' => ['integer']]);
        if (! empty($data['venue_ids'])) {
            abort_unless($request->user()->hasPermissionScope('venues.view', 'ALL'), 403);
        }
        if (! empty($data['manager_ids'])) {
            abort_unless($request->user()->hasPermissionScope('employees.view', 'ALL'), 403);
        }
        $start = Carbon::parse($data['starts_at'])->utc();
        $end = Carbon::parse($data['ends_at'])->utc();
        $activeEvent = fn ($q) => $q->where(fn ($q) => $q->where('status', '!=', 'CANCELLED')->orWhereNull('status'))->when($event, fn ($q) => $q->whereKeyNot($event->id));
        $query = Event::query()->where($activeEvent)->where('starts_at', '<', $end)->where('ends_at', '>', $start);
        $venues = ! empty($data['venue_ids']) && EventLocation::query()->whereIn('venue_id', $data['venue_ids'])
            ->whereHas('event', $activeEvent)
            ->where(function ($query) use ($start, $end): void {
                $query->whereHas('schedules', fn ($q) => $q->where('status', '!=', 'CANCELLED')->where('starts_at', '<', $end)->where('ends_at', '>', $start))
                    ->orWhere(function ($query) use ($start, $end): void {
                        $query->whereDoesntHave('schedules', fn ($q) => $q->where('status', '!=', 'CANCELLED'))
                            ->whereHas('event', fn ($q) => $q->where('starts_at', '<', $end)->where('ends_at', '>', $start));
                    });
            })->exists();
        $managers = ! empty($data['manager_ids']) && (clone $query)->whereHas('managers', fn ($q) => $q->whereIn('employees.id', $data['manager_ids']))->exists();

        return response()->json(['venues' => $venues, 'managers' => $managers]);
    }

    private function relations($query, $user): void
    {
        if ($user->hasPermissionScope('customers.view', 'ALL')) {
            $query->with('customer:id,name,code');
        }
        if ($user->hasPermissionScope('venues.view', 'ALL')) {
            $query->with('locations.venue:id,name');
        }
        if ($user->hasPermissionScope('employees.view', 'ALL')) {
            $query->with('managers:id,name');
        }
    }
}
