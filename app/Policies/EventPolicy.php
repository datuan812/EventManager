<?php

namespace App\Policies;

use App\Models\Event;
use App\Models\User;
use App\Services\EventVisibility;

class EventPolicy
{
    public function __construct(private EventVisibility $visibility) {}

    public function viewAny(User $user): bool
    {
        $scopes = $user->effectivePermissions()['events.view'] ?? [];

        return in_array('ALL', $scopes, true) || (count(array_intersect(['MANAGED', 'ASSIGNED'], $scopes)) > 0 && $user->employee()->exists());
    }

    public function view(User $user, Event $event): bool
    {
        return $this->visibility->query($user)->whereKey($event->id)->exists();
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionScope('events.create', 'ALL');
    }

    public function update(User $user, Event $event): bool
    {
        return $this->canAct($user, $event, 'events.update');
    }

    public function status(User $user, Event $event): bool
    {
        return $this->canAct($user, $event, 'events.status');
    }

    public function cancel(User $user, Event $event): bool
    {
        return $this->canAct($user, $event, 'events.cancel');
    }

    public function manageLocations(User $user, Event $event): bool
    {
        return $this->canAct($user, $event, 'events.manage-locations');
    }

    public function manageSchedules(User $user, Event $event): bool
    {
        return $this->canAct($user, $event, 'events.manage-schedules');
    }

    public function manageManagers(User $user, Event $event): bool
    {
        return $this->canAct($user, $event, 'events.manage-managers');
    }

    public function viewActivity(User $user, Event $event): bool
    {
        return $this->canAct($user, $event, 'events.view-activity');
    }

    private function canAct(User $user, Event $event, string $permission): bool
    {
        return $this->view($user, $event) && $this->visibility->query($user, $permission)->whereKey($event->id)->exists();
    }
}
