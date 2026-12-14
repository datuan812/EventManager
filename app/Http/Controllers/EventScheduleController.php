<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveEventScheduleRequest;
use App\Models\Event;
use App\Models\EventLocation;
use App\Models\EventSchedule;
use App\Services\EventManagementService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class EventScheduleController extends Controller
{
    public function conflicts(Request $request, Event $event): JsonResponse
    {
        Gate::authorize('manageSchedules', $event);
        abort_unless($request->user()->hasPermissionScope('venues.view', 'ALL'), 403);
        $data = $request->validate(['event_location_id' => ['required', 'integer'], 'schedule_id' => ['nullable', 'integer', Rule::exists('event_schedules', 'id')->where('event_id', $event->id)], 'starts_at' => ['required', 'date'], 'ends_at' => ['required', 'date', 'after:starts_at']]);
        $location = $event->locations()->whereKey($data['event_location_id'])->firstOrFail();
        $start = Carbon::parse($data['starts_at'])->utc();
        $end = Carbon::parse($data['ends_at'])->utc();
        $hasConflict = EventLocation::query()->where('venue_id', $location->venue_id)
            ->whereHas('event', fn ($q) => $q->where(fn ($q) => $q->where('status', '!=', 'CANCELLED')->orWhereNull('status')))
            ->where(function ($query) use ($start, $end, $event, $data): void {
                $query->whereHas('schedules', fn ($q) => $q->where('status', '!=', 'CANCELLED')->when($data['schedule_id'] ?? null, fn ($q, $id) => $q->whereKeyNot($id))->where('starts_at', '<', $end)->where('ends_at', '>', $start))
                    ->orWhere(fn ($q) => $q->where('event_id', '!=', $event->id)->whereDoesntHave('schedules', fn ($q) => $q->where('status', '!=', 'CANCELLED'))
                        ->whereHas('event', fn ($q) => $q->where('starts_at', '<', $end)->where('ends_at', '>', $start)));
            })->exists();

        return response()->json(['venues' => $hasConflict]);
    }

    public function index(Event $event): JsonResponse
    {
        Gate::authorize('view', $event);
        $schedules = $event->schedules()->orderBy('starts_at')->orderBy('id')->get();
        if (! request()->user()->hasPermissionScope('venues.view', 'ALL')) {
            $schedules->makeHidden('event_location_id');
        }

        return response()->json($schedules);
    }

    public function store(SaveEventScheduleRequest $request, Event $event, EventManagementService $service): JsonResponse
    {
        $schedule = $service->saveSchedule($event, null, $request->validated(), $request->user());
        if (! $request->user()->hasPermissionScope('venues.view', 'ALL')) {
            $schedule->makeHidden('event_location_id');
        }

        return response()->json($schedule, 201);
    }

    public function update(SaveEventScheduleRequest $request, Event $event, EventSchedule $schedule, EventManagementService $service): JsonResponse
    {
        abort_unless($schedule->event_id === $event->id, 404);

        $schedule = $service->saveSchedule($event, $schedule, $request->validated(), $request->user());
        if (! $request->user()->hasPermissionScope('venues.view', 'ALL')) {
            $schedule->makeHidden('event_location_id');
        }

        return response()->json($schedule);
    }

    public function cancel(Event $event, EventSchedule $schedule, EventManagementService $service): JsonResponse
    {
        Gate::authorize('manageSchedules', $event);
        abort_unless($schedule->event_id === $event->id, 404);
        $service->cancelSchedule($event, $schedule, request()->user());

        return response()->json(['status' => 'CANCELLED']);
    }
}
