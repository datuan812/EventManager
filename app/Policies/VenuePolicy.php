<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Venue;

class VenuePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionScope('venues.view', 'ALL');
    }

    public function view(User $user, Venue $venue): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionScope('venues.create', 'ALL');
    }

    public function update(User $user, Venue $venue): bool
    {
        return $this->view($user, $venue) && $user->hasPermissionScope('venues.update', 'ALL');
    }

    public function changeStatus(User $user, Venue $venue): bool
    {
        return $this->view($user, $venue) && $user->hasPermissionScope('venues.status', 'ALL');
    }
}
