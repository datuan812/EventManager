<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RoleManagementService
{
    public function create(array $data, User $actor): Role
    {
        return DB::transaction(function () use ($data, $actor): Role {
            $role = Role::create($data);
            $this->audit($actor, $role, 'role.created');

            return $role;
        });
    }

    public function update(Role $role, array $data, User $actor): void
    {
        DB::transaction(function () use ($role, $data, $actor): void {
            $role->update($data);
            $this->audit($actor, $role, 'role.updated');
        });
    }

    public function assignPermissions(Role $role, array $grants, User $actor): void
    {
        DB::transaction(function () use ($role, $grants, $actor): void {
            $role = Role::whereKey($role->id)->lockForUpdate()->firstOrFail();
            if ($role->code === 'ADMIN' || $actor->roles()->whereKey($role->id)->exists()) {
                throw ValidationException::withMessages(['permissions' => 'Không thể thay đổi quyền của ADMIN hoặc vai trò của chính bạn.']);
            }

            $permissions = Permission::whereIn('id', array_column($grants, 'id'))->get()->keyBy('id');
            $rows = [];
            foreach ($grants as $grant) {
                $permission = $permissions->get($grant['id']);
                if (! $permission || ! $actor->hasPermissionScope($permission->code, $grant['scope'])) {
                    throw ValidationException::withMessages(['permissions' => 'Không thể cấp quyền vượt quá quyền của bạn.']);
                }
                $key = $grant['id'].':'.$grant['scope'];
                $rows[$key] = ['role_id' => $role->id, 'permission_id' => $grant['id'], 'scope' => $grant['scope']];
            }

            DB::table('permission_role')->where('role_id', $role->id)->delete();
            if ($rows !== []) {
                DB::table('permission_role')->insert(array_values($rows));
            }
            $this->audit($actor, $role, 'role.permissions_changed', ['grants' => array_values($grants)]);
        });
    }

    private function audit(User $actor, Role $role, string $action, ?array $changes = null): void
    {
        AuditLog::create([
            'user_id' => $actor->id,
            'action' => $action,
            'subject_type' => Role::class,
            'subject_id' => $role->id,
            'changes' => $changes,
            'ip_address' => request()->ip(),
        ]);
    }
}
