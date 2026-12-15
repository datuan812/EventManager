<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Support\PermissionRegistry;
use Carbon\CarbonImmutable;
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

    public function assignPermissions(Role $role, array $data, User $actor): void
    {
        DB::transaction(function () use ($role, $data, $actor): void {
            $grants = $data['permissions'] ?? [];
            $role = Role::whereKey($role->id)->lockForUpdate()->firstOrFail();
            if (! empty($data['role_updated_at'] ?? null) && ! $role->updated_at?->equalTo(CarbonImmutable::parse($data['role_updated_at']))) {
                throw ValidationException::withMessages(['permissions' => 'Vai trò đã được thay đổi bởi người khác. Hãy tải lại trước khi lưu.']);
            }
            if ($role->code === 'ADMIN' || $actor->roles()->whereKey($role->id)->exists()) {
                throw ValidationException::withMessages(['permissions' => 'Không thể thay đổi quyền của ADMIN hoặc vai trò của chính bạn.']);
            }

            $permissions = Permission::whereIn('id', array_column($grants, 'id'))->get()->keyBy('id');
            $rows = [];
            foreach ($grants as $grant) {
                $permission = $permissions->get($grant['id']);
                if (! $permission || ! in_array($grant['scope'], PermissionRegistry::supportedScopes($permission->code), true)) {
                    throw ValidationException::withMessages(['permissions' => "Scope {$grant['scope']} không được hỗ trợ cho permission này."]);
                }
                if (! $actor->hasPermissionScope($permission->code, $grant['scope'])) {
                    throw ValidationException::withMessages(['permissions' => 'Không thể cấp quyền vượt quá quyền của bạn.']);
                }
                $key = $grant['id'].':'.$grant['scope'];
                $rows[$key] = ['role_id' => $role->id, 'permission_id' => $grant['id'], 'scope' => $grant['scope']];
            }

            $before = DB::table('permission_role')->where('role_id', $role->id)->get(['permission_id', 'scope'])->map(fn ($row): array => ['id' => $row->permission_id, 'scope' => $row->scope])->all();
            DB::table('permission_role')->where('role_id', $role->id)->delete();
            if ($rows !== []) {
                DB::table('permission_role')->insert(array_values($rows));
            }
            $this->audit($actor, $role, 'role.permissions_changed', ['before' => $before, 'after' => array_values($grants)]);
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
