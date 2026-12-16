<?php

namespace App\Services;

use App\Enums\EmploymentStatus;
use App\Models\AuditLog;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Position;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EmployeeManagementService
{
    public function createWithExistingUser(array $data, User $actor): Employee
    {
        return DB::transaction(function () use ($data, $actor): Employee {
            $userId = (int) $data['user_id'];
            unset($data['user_id']);
            $employee = $this->save(new Employee, $data, $actor);
            $this->linkUser($employee, $userId, $actor);

            return $employee->fresh();
        }, 3);
    }

    public function createWithUser(array $data, User $actor, UserManagementService $users): Employee
    {
        return DB::transaction(function () use ($data, $actor, $users): Employee {
            $account = $data['account'];
            unset($data['account']);
            $employee = $this->save(new Employee, $data, $actor);
            $this->createUser($employee, $account, $actor, $users);

            return $employee->fresh();
        }, 3);
    }

    public function save(Employee $employee, array $data, User $actor): Employee
    {
        return DB::transaction(function () use ($employee, $data, $actor): Employee {
            if ($employee->exists) {
                $employee = Employee::whereKey($employee->id)->lockForUpdate()->firstOrFail();
            }
            $created = ! $employee->exists;
            $newDepartment = array_key_exists('department_id', $data) ? $data['department_id'] : $employee->department_id;
            if ($employee->exists && (int) $employee->department_id !== (int) $newDepartment) {
                $this->ensureNotDepartmentHead($employee);
            }
            $this->checkAssignment(Department::class, $newDepartment, $employee->department_id, 'department_id');
            $newPosition = array_key_exists('position_id', $data) ? $data['position_id'] : $employee->position_id;
            $this->checkAssignment(Position::class, $newPosition, $employee->position_id, 'position_id');
            if (array_key_exists('manager_id', $data)) {
                $this->checkManager($employee, $data['manager_id']);
            }
            if ($created) {
                $employee->status = EmploymentStatus::Active->value;
                do {
                    $code = 'NV'.str_pad((string) random_int(0, 999999999999), 12, '0', STR_PAD_LEFT);
                } while (Employee::withTrashed()->where('code', $code)->exists());
                $employee->code = $code;
            }
            $employee->fill($data)->save();
            $this->audit($actor, $employee, $created ? 'employee.created' : 'employee.updated', array_keys($data));

            return $employee;
        }, 3);
    }

    public function changeStatus(Employee $employee, string $status, User $actor): void
    {
        DB::transaction(function () use ($employee, $status, $actor): void {
            $employee = Employee::whereKey($employee->id)->lockForUpdate()->firstOrFail();
            if ($status !== EmploymentStatus::Active->value) {
                $this->ensureNotDepartmentHead($employee);
            }
            $previous = $employee->status;
            $employee->update(['status' => $status]);
            $this->audit($actor, $employee, 'employee.status_changed', ['status'], ['from' => $previous, 'to' => $status]);
        }, 3);
    }

    public function linkUser(Employee $employee, ?int $userId, User $actor): void
    {
        DB::transaction(function () use ($employee, $userId, $actor): void {
            $employee = Employee::whereKey($employee->id)->lockForUpdate()->firstOrFail();
            if ($userId !== null) {
                User::whereKey($userId)->lockForUpdate()->firstOrFail();
                if (Employee::withTrashed()->where('user_id', $userId)->whereKeyNot($employee->id)->exists()) {
                    throw ValidationException::withMessages(['user_id' => 'Tài khoản đã được liên kết với nhân viên khác.']);
                }
            }
            $employee->update(['user_id' => $userId]);
            $this->audit($actor, $employee, 'employee.user_linked', ['user_id']);
        }, 3);
    }

    public function createUser(Employee $employee, array $data, User $actor, UserManagementService $users): void
    {
        DB::transaction(function () use ($employee, $data, $actor, $users): void {
            $employee = Employee::whereKey($employee->id)->lockForUpdate()->firstOrFail();
            if ($employee->user_id !== null) {
                throw ValidationException::withMessages(['user' => 'Nhân viên đã có tài khoản.']);
            }
            $roleIds = $data['role_ids'] ?? [];
            unset($data['role_ids']);
            $user = $users->create($data, $actor);
            if ($roleIds !== []) {
                $users->assignRoles($user, $roleIds, $actor);
            }
            $employee->update(['user_id' => $user->id]);
            $this->audit($actor, $employee, 'employee.user_linked', ['user_id']);
        }, 3);
    }

    /** @param class-string<Department|Position> $model */
    private function checkAssignment(string $model, mixed $newId, mixed $oldId, string $field): void
    {
        if ($newId === null) {
            return;
        }
        $record = $model::query()->whereKey($newId)->lockForUpdate()->first();
        if (! $record || ($record->status !== 'ACTIVE' && (int) $newId !== (int) $oldId)) {
            throw ValidationException::withMessages([$field => 'Không thể gán danh mục đã ngừng hoạt động.']);
        }
    }

    private function ensureNotDepartmentHead(Employee $employee): void
    {
        if (Department::where('head_employee_id', $employee->id)->lockForUpdate()->exists()) {
            throw ValidationException::withMessages(['employee' => 'Hãy thay đổi trưởng phòng trước khi chuyển phòng hoặc đổi trạng thái nhân viên.']);
        }
    }

    private function checkManager(Employee $employee, mixed $managerId): void
    {
        $visited = [];
        while ($managerId !== null) {
            $id = (int) $managerId;
            if (($employee->exists && $id === $employee->id) || isset($visited[$id])) {
                throw ValidationException::withMessages(['manager_id' => 'Quan hệ quản lý không được tạo thành vòng lặp.']);
            }
            $visited[$id] = true;
            $manager = Employee::whereKey($id)->lockForUpdate()->first();
            if (! $manager) {
                throw ValidationException::withMessages(['manager_id' => 'Không tìm thấy người quản lý.']);
            }
            $managerId = $manager->manager_id;
        }
    }

    /** @param list<string> $fields */
    public function audit(User $actor, Employee $employee, string $action, array $fields, array $details = []): void
    {
        AuditLog::create([
            'user_id' => $actor->id,
            'action' => $action,
            'subject_type' => Employee::class,
            'subject_id' => $employee->id,
            'changes' => ['fields' => $fields, ...$details],
            'ip_address' => request()->ip(),
        ]);
    }
}
