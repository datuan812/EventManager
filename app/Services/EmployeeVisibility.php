<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class EmployeeVisibility
{
    /** @return Builder<Employee> */
    public function query(User $user, string $permission = 'employees.view'): Builder
    {
        $query = Employee::query();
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
            if (in_array('SELF', $scopes, true)) {
                $query->orWhereKey($employeeId);
            }
            if (in_array('MANAGED', $scopes, true)) {
                $query->orWhere('manager_id', $employeeId);
            }
        });
    }
}
