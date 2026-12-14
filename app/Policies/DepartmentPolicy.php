<?php

namespace App\Policies;

use App\Models\Department;
use App\Models\User;

class DepartmentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionScope('departments.view', 'ALL');
    }

    public function view(User $user, Department $department): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionScope('departments.create', 'ALL');
    }

    public function update(User $user, Department $department): bool
    {
        return $this->view($user, $department) && $user->hasPermissionScope('departments.update', 'ALL');
    }

    public function changeStatus(User $user, Department $department): bool
    {
        return $this->view($user, $department) && $user->hasPermissionScope('departments.status', 'ALL');
    }
}
