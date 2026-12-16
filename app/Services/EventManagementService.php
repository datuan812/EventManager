<?php

namespace App\Services;

use App\Enums\EventStatus;
use App\Models\AuditLog;
use App\Models\CustomerContact;
use App\Models\Employee;
use App\Models\Event;
use App\Models\EventLocation;
use App\Models\EventSchedule;
use App\Models\User;
use App\Models\Venue;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EventManagementService
{
    public function setRelations(Event $event, array $ids, string $kind, User $actor): void
    {
        DB::transaction(function () use ($event, $ids, $kind, $actor): void {
            $event = Event::whereKey($event->id)->lockForUpdate()->firstOrFail();
            $before = $kind === 'venues' ? $event->locations()->pluck('venue_id')->all() : $event->managers()->pluck('employees.id')->all();
            if ($kind === 'venues') {
                $this->syncVenues($event, $ids);
            } else {
                $this->syncManagers($event, $ids);
            }
            $key = $kind === 'venues' ? 'venue_ids' : 'manager_ids';
            $this->audit($actor, $event, 'event.'.$kind.'_changed', [$key], ['before' => [$key => $before], 'after' => [$key => $ids]]);
        }, 3);
    }

    public function save(Event $event, array $data, User $actor): Event
    {
        return DB::transaction(function () use ($event, $data, $actor): Event {
            if ($event->exists) {
                $event = Event::whereKey($event->id)->lockForUpdate()->firstOrFail();
            }
            $created = ! $event->exists;
            $venueIds = $data['venue_ids'] ?? null;
            $managerIds = $data['manager_ids'] ?? null;
            $before = $created ? [] : [
                'customer_id' => $event->customer_id,
                'customer_contact_id' => $event->customer_contact_id,
                'starts_at' => $event->starts_at?->toISOString(),
                'ends_at' => $event->ends_at?->toISOString(),
                ...($venueIds !== null ? ['venue_ids' => $event->locations()->pluck('venue_id')->all()] : []),
                ...($managerIds !== null ? ['manager_ids' => $event->managers()->pluck('employees.id')->all()] : []),
            ];
            unset($data['venue_ids'], $data['manager_ids']);
            if (isset($data['customer_contact_id'])) {
                $customerId = $data['customer_id'] ?? $event->customer_id;
                if (! CustomerContact::whereKey($data['customer_contact_id'])->where('customer_id', $customerId)->exists()) {
                    throw ValidationException::withMessages(['customer_contact_id' => 'Người liên hệ không thuộc khách hàng đã chọn.']);
                }
            }
            if (array_key_exists('customer_id', $data) && $data['customer_id'] !== $event->customer_id && ! array_key_exists('customer_contact_id', $data)) {
                $data['customer_contact_id'] = null;
            }
            foreach (['starts_at', 'ends_at'] as $key) {
                $data[$key] = Carbon::parse($data[$key])->utc();
            }
            if ($created) {
                do {
                    $code = 'SK'.str_pad((string) random_int(0, 999999999999), 12, '0', STR_PAD_LEFT);
                } while (Event::withTrashed()->where('code', $code)->exists());
                $event->code = $code;
                $event->status = EventStatus::Draft->value;
                $event->created_by = $actor->id;
            }
            $event->fill($data)->save();
            if ($venueIds !== null) {
                $this->syncVenues($event, $venueIds);
            }
            if ($managerIds !== null) {
                $this->syncManagers($event, $managerIds);
            }
            $after = [
                'customer_id' => $event->customer_id,
                'customer_contact_id' => $event->customer_contact_id,
                'starts_at' => $event->starts_at?->toISOString(),
                'ends_at' => $event->ends_at?->toISOString(),
                ...($venueIds !== null ? ['venue_ids' => $venueIds] : []),
                ...($managerIds !== null ? ['manager_ids' => $managerIds] : []),
            ];
            $this->audit($actor, $event, $created ? 'event.created' : 'event.updated', array_merge(array_keys($data), $venueIds !== null ? ['venue_ids'] : [], $managerIds !== null ? ['manager_ids'] : []), ['before' => $before, 'after' => $after]);

            return $event;
        }, 3);
    }

    private function syncVenues(Event $event, array $ids): void
    {
        $current = $event->locations()->lockForUpdate()->get();
        $existing = $current->pluck('venue_id')->all();
        foreach (array_diff($ids, $existing) as $id) {
            $venue = Venue::whereKey($id)->lockForUpdate()->first();
            if (! $venue || $venue->status !== 'ACTIVE') {
                throw ValidationException::withMessages(['venue_ids' => 'Không thể thêm địa điểm ngừng hoạt động.']);
            }
            $event->locations()->create(['venue_id' => $id]);
        }
        foreach ($current->whereNotIn('venue_id', $ids) as $location) {
            if ($location->schedules()->exists()) {
                throw ValidationException::withMessages(['venue_ids' => 'Không thể gỡ địa điểm đã liên kết lịch trình.']);
            }
            if (DB::table('event_assignments')->where('event_location_id', $location->id)->exists()) {
                throw ValidationException::withMessages(['venue_ids' => 'Không thể gỡ địa điểm đã liên kết phân công nhân sự.']);
            }
            $location->delete();
        }
    }

    private function syncManagers(Event $event, array $ids): void
    {
        $existing = $event->managers()->pluck('employees.id')->all();
        foreach (array_diff($ids, $existing) as $id) {
            $employee = Employee::whereKey($id)->lockForUpdate()->first();
            if (! $employee || $employee->status !== 'ACTIVE') {
                throw ValidationException::withMessages(['manager_ids' => 'Người phụ trách mới phải đang làm việc.']);
            }
        }
        $event->managers()->sync($ids);
    }

    public function changeStatus(Event $event, string $status, ?string $notes, User $actor): void
    {
        DB::transaction(function () use ($event, $status, $notes, $actor): void {
            $event = Event::whereKey($event->id)->lockForUpdate()->firstOrFail();
            if ($event->status === $status) {
                throw ValidationException::withMessages(['status' => 'Sự kiện đã ở trạng thái này.']);
            }
            $previous = $event->status;
            $event->update(['status' => $status]);
            $event->statusHistory()->create(['user_id' => $actor->id, 'previous_status' => $previous, 'status' => $status, 'notes' => $notes]);
            $this->audit($actor, $event, 'event.status_changed', ['status'], ['from' => $previous, 'to' => $status]);
        }, 3);
    }

    public function saveSchedule(Event $event, ?EventSchedule $schedule, array $data, User $actor): EventSchedule
    {
        return DB::transaction(function () use ($event, $schedule, $data, $actor): EventSchedule {
            Event::whereKey($event->id)->lockForUpdate()->firstOrFail();
            if ($schedule) {
                $schedule = $event->schedules()->whereKey($schedule->id)->lockForUpdate()->firstOrFail();
            } else {
                $schedule = new EventSchedule(['event_id' => $event->id, 'status' => 'ACTIVE']);
            }
            if (! empty($data['event_location_id']) && ! EventLocation::where('event_id', $event->id)->whereKey($data['event_location_id'])->exists()) {
                throw ValidationException::withMessages(['event_location_id' => 'Địa điểm không thuộc sự kiện.']);
            }
            foreach (['starts_at', 'ends_at'] as $key) {
                $data[$key] = Carbon::parse($data[$key])->utc();
            }
            $created = ! $schedule->exists;
            $schedule->fill($data)->save();
            $this->audit($actor, $event, $created ? 'event.schedule_created' : 'event.schedule_updated', ['schedule_id', ...array_keys($data)], ['schedule_id' => $schedule->id]);

            return $schedule;
        }, 3);
    }

    public function cancelSchedule(Event $event, EventSchedule $schedule, User $actor): void
    {
        DB::transaction(function () use ($event, $schedule, $actor): void {
            Event::whereKey($event->id)->lockForUpdate()->firstOrFail();
            $schedule = $event->schedules()->whereKey($schedule->id)->lockForUpdate()->firstOrFail();
            $schedule->update(['status' => 'CANCELLED']);
            $this->audit($actor, $event, 'event.schedule_cancelled', ['status'], ['schedule_id' => $schedule->id]);
        }, 3);
    }

    private function audit(User $actor, Event $event, string $action, array $fields, array $details = []): void
    {
        AuditLog::create(['user_id' => $actor->id, 'action' => $action, 'subject_type' => Event::class, 'subject_id' => $event->id, 'changes' => ['fields' => $fields, ...$details], 'ip_address' => request()->ip()]);
    }
}
