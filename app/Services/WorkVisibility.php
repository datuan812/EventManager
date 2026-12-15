<?php

namespace App\Services;

use App\Models\Event;
use App\Models\EventAssignment;
use App\Models\EventTask;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class WorkVisibility
{
    public function assignments(User $user, string $permission = 'event-assignments.view'): Builder
    {
        $query = EventAssignment::query()->whereIn('event_id', app(EventVisibility::class)->query($user)->select('events.id'))
            ->whereIn('employee_id', app(EmployeeVisibility::class)->query($user)->select('employees.id'));
        $scopes = $user->effectivePermissions()[$permission] ?? [];
        if (in_array('ALL', $scopes, true)) {
            return $query;
        }
        $employee = $user->employee()->value('id');

        return $query->where(function (Builder $q) use ($scopes, $employee): void {
            $q->whereRaw('1=0');
            if (! $employee) {
                return;
            }
            if (in_array('SELF', $scopes, true) || in_array('ASSIGNED', $scopes, true)) {
                $q->orWhere('employee_id', $employee);
            }
            if (in_array('MANAGED', $scopes, true)) {
                $q->orWhereHas('event.managers', fn (Builder $q) => $q->where('employees.id', $employee));
            }
        });
    }

    public function tasks(User $user, string $permission = 'event-tasks.view'): Builder
    {
        $query = EventTask::query()->whereIn('event_id', app(EventVisibility::class)->query($user)->select('events.id'));
        $scopes = $user->effectivePermissions()[$permission] ?? [];
        if (in_array('ALL', $scopes, true)) {
            return $query;
        }
        $employee = $user->employee()->value('id');

        return $query->where(function (Builder $q) use ($scopes, $employee): void {
            $q->whereRaw('1=0');
            if (! $employee) {
                return;
            }
            if (in_array('SELF', $scopes, true) || in_array('ASSIGNED', $scopes, true)) {
                $q->orWhere('employee_id', $employee);
            }
            if (in_array('MANAGED', $scopes, true)) {
                $q->orWhereHas('event.managers', fn (Builder $q) => $q->where('employees.id', $employee));
            }
        });
    }

    public function canEvent(User $user, Event $event, string $permission): bool
    {
        if (! $user->can('view', $event)) {
            return false;
        }
        $scopes = $user->effectivePermissions()[$permission] ?? [];
        if (in_array('ALL', $scopes, true)) {
            return true;
        }
        $employee = $user->employee()->value('id');
        if (! $employee) {
            return false;
        }

        return (in_array('MANAGED', $scopes, true) && $event->managers()->where('employees.id', $employee)->exists()) || (in_array('ASSIGNED', $scopes, true) && $event->activeEmployees()->where('employees.id', $employee)->exists());
    }
}
