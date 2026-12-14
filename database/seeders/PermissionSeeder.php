<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $permissions = [
            'users.view' => 'Xem tài khoản',
            'users.create' => 'Tạo tài khoản',
            'users.update' => 'Cập nhật tài khoản',
            'users.status' => 'Thay đổi trạng thái tài khoản',
            'users.reset-password' => 'Đặt lại mật khẩu',
            'users.assign-roles' => 'Gán vai trò',
            'roles.view' => 'Xem vai trò và quyền',
            'roles.create' => 'Tạo vai trò',
            'roles.update' => 'Cập nhật vai trò',
            'roles.assign-permissions' => 'Gán quyền cho vai trò',
        ];

        DB::transaction(function () use ($permissions): void {
            $admin = Role::where('code', 'ADMIN')->firstOrFail();
            foreach ($permissions as $code => $name) {
                $permission = Permission::firstOrCreate(['code' => $code], ['name' => $name]);
                DB::table('permission_role')->insertOrIgnore([
                    'role_id' => $admin->id,
                    'permission_id' => $permission->id,
                    'scope' => 'ALL',
                ]);
            }
        });
    }
}
