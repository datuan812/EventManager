<?php

namespace App\Policies;

use App\Models\Position;
use App\Models\User;

class PositionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionScope('positions.view', 'ALL');
    }

    public function view(User $user, Position $position): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionScope('positions.create', 'ALL');
    }

    public function update(User $user, Position $position): bool
    {
        return $this->view($user, $position) && $user->hasPermissionScope('positions.update', 'ALL');
    }

    public function changeStatus(User $user, Position $position): bool
    {
        return $this->view($user, $position) && $user->hasPermissionScope('positions.status', 'ALL');
    }
}
