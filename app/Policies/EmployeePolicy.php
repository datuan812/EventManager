<?php

namespace App\Policies;

use App\Models\Employee;
use App\Models\User;
use App\Services\EmployeeVisibility;

class EmployeePolicy
{
    public function __construct(private EmployeeVisibility $visibility) {}

    public function viewAny(User $user): bool
    {
        $scopes = $user->effectivePermissions()['employees.view'] ?? [];

        return in_array('ALL', $scopes, true)
            || (count(array_intersect(['SELF', 'MANAGED'], $scopes)) > 0 && $user->employee()->exists());
    }

    public function view(User $user, Employee $employee): bool
    {
        return $this->visibility->query($user)->whereKey($employee->id)->exists();
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionScope('employees.create', 'ALL');
    }

    public function update(User $user, Employee $employee): bool
    {
        return $this->view($user, $employee) && $user->hasPermissionScope('employees.update', 'ALL');
    }

    public function changeStatus(User $user, Employee $employee): bool
    {
        return $this->view($user, $employee) && $user->hasPermissionScope('employees.status', 'ALL');
    }

    public function linkUser(User $user, Employee $employee): bool
    {
        return $this->view($user, $employee)
            && $user->hasPermissionScope('employees.link-user', 'ALL')
            && $user->hasPermissionScope('users.view', 'ALL');
    }

    public function viewActivity(User $user, Employee $employee): bool
    {
        return $this->view($user, $employee) && $user->hasPermissionScope('employees.view-activity', 'ALL');
    }
}
