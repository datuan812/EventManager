<?php

namespace App\Policies;

use App\Models\User;

class UserManagementPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->hasPermissionScope('users.view', 'ALL') || $actor->hasPermissionScope('users.view', 'SELF');
    }

    public function view(User $actor, User $target): bool
    {
        return $actor->hasPermissionScope('users.view', 'ALL')
            || ($actor->is($target) && $actor->hasPermissionScope('users.view', 'SELF'));
    }
}
