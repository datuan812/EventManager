<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class UserManagementService
{
    public function create(array $data, User $actor): User
    {
        return DB::transaction(function () use ($data, $actor): User {
            $data['password'] = Hash::make($data['password']);
            $user = User::create($data + ['status' => 'ACTIVE', 'must_change_password' => true]);
            $this->audit($actor, $user, 'user.created');

            return $user;
        });
    }

    public function update(User $user, array $data, User $actor): void
    {
        $this->ensureCanManageTarget($actor, $user);
        DB::transaction(function () use ($user, $data, $actor): void {
            $user->fill($data);
            if ($user->isDirty('email')) {
                $user->email_verified_at = null;
            }
            $user->save();
            $this->audit($actor, $user, 'user.updated', ['fields' => array_keys($data)]);
        });
    }

    public function changeStatus(User $user, string $status, User $actor): void
    {
        $this->ensureCanManageTarget($actor, $user);
        if ($actor->is($user)) {
            throw ValidationException::withMessages(['status' => 'Không thể thay đổi trạng thái tài khoản của chính bạn.']);
        }

        DB::transaction(function () use ($user, $status, $actor): void {
            $admin = Role::where('code', 'ADMIN')->lockForUpdate()->firstOrFail();
            $user = User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            if ($status !== 'ACTIVE') {
                $this->ensureNotLastAdmin($user, $admin);
            }
            $oldStatus = $user->status;
            $user->update(['status' => $status]);
            $this->audit($actor, $user, 'user.status_changed', ['from' => $oldStatus, 'to' => $status]);
        });
    }

    /** @param list<int> $roleIds */
    public function assignRoles(User $user, array $roleIds, User $actor): void
    {
        $this->ensureCanManageTarget($actor, $user);
        if ($actor->is($user)) {
            throw ValidationException::withMessages(['role_ids' => 'Không thể thay đổi vai trò của chính bạn.']);
        }

        DB::transaction(function () use ($user, $roleIds, $actor): void {
            $admin = Role::where('code', 'ADMIN')->lockForUpdate()->firstOrFail();
            $user = User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            $roles = Role::with('permissions')->whereIn('id', $roleIds)->get();
            foreach ($roles as $role) {
                foreach ($role->permissions as $permission) {
                    if (! $actor->hasPermissionScope($permission->code, $permission->pivot->scope)) {
                        throw ValidationException::withMessages(['role_ids' => 'Không thể cấp quyền vượt quá quyền của bạn.']);
                    }
                }
            }
            if (! in_array($admin->id, $roles->modelKeys(), true)) {
                $this->ensureNotLastAdmin($user, $admin);
            }
            $oldRoles = $user->roles()->pluck('roles.id')->all();
            $user->roles()->sync($roleIds);
            $this->audit($actor, $user, 'user.roles_changed', ['from' => $oldRoles, 'to' => $roleIds]);
        });
    }

    public function resetPassword(User $user, string $password, User $actor): void
    {
        $this->ensureCanManageTarget($actor, $user);
        if ($actor->is($user)) {
            throw ValidationException::withMessages(['password' => 'Hãy đổi mật khẩu cá nhân trong phần cài đặt.']);
        }

        DB::transaction(function () use ($user, $password, $actor): void {
            $user->update(['password' => Hash::make($password), 'must_change_password' => true]);
            $this->audit($actor, $user, 'user.password_reset');
        });
    }

    private function ensureNotLastAdmin(User $user, Role $admin): void
    {
        if ($user->status === 'ACTIVE'
            && $user->roles()->whereKey($admin->id)->exists()
            && $admin->users()->where('status', 'ACTIVE')->count() <= 1) {
            throw ValidationException::withMessages(['user' => 'Không thể vô hiệu hóa quản trị viên cuối cùng.']);
        }
    }

    private function ensureCanManageTarget(User $actor, User $target): void
    {
        foreach ($target->effectivePermissions() as $permission => $scopes) {
            foreach ($scopes as $scope) {
                if (! $actor->hasPermissionScope($permission, $scope)) {
                    throw ValidationException::withMessages(['user' => 'Không thể quản lý tài khoản có quyền vượt quá quyền của bạn.']);
                }
            }
        }
    }

    private function audit(User $actor, User $subject, string $action, ?array $changes = null): void
    {
        AuditLog::create([
            'user_id' => $actor->id,
            'action' => $action,
            'subject_type' => User::class,
            'subject_id' => $subject->id,
            'changes' => $changes,
            'ip_address' => request()->ip(),
        ]);
    }
}
