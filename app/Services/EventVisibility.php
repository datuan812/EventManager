<?php

namespace App\Services;

use App\Models\Event;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class EventVisibility
{
    /** @return Builder<Event> */
    public function query(User $user, string $permission = 'events.view'): Builder
    {
        $query = Event::query();
        $scopes = $user->effectivePermissions()[$permission] ?? [];
        if (in_array('ALL', $scopes, true)) {
            return $query;
        }
        $employeeId = $user->employee()->value('id');
        if (! $employeeId) {
            return $query->whereRaw('1 = 0');
        }

        return $query->where(function (Builder $query) use ($scopes, $employeeId): void {
            $query->whereRaw('1 = 0');
            if (in_array('MANAGED', $scopes, true)) {
                $query->orWhereHas('managers', fn (Builder $q) => $q->whereKey($employeeId));
            }
            if (in_array('ASSIGNED', $scopes, true)) {
                $query->orWhereHas('activeEmployees', fn (Builder $q) => $q->whereKey($employeeId));
            }
        });
    }
}
