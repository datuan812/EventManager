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
            'departments.view' => 'Xem phòng ban',
            'departments.create' => 'Tạo phòng ban',
            'departments.update' => 'Cập nhật phòng ban',
            'departments.status' => 'Thay đổi trạng thái phòng ban',
            'positions.view' => 'Xem chức vụ',
            'positions.create' => 'Tạo chức vụ',
            'positions.update' => 'Cập nhật chức vụ',
            'positions.status' => 'Thay đổi trạng thái chức vụ',
            'employees.view' => 'Xem nhân viên',
            'employees.create' => 'Tạo nhân viên',
            'employees.update' => 'Cập nhật nhân viên',
            'employees.status' => 'Thay đổi trạng thái nhân viên',
            'employees.link-user' => 'Liên kết tài khoản nhân viên',
            'employees.view-activity' => 'Xem hoạt động nhân viên',
            'customers.view' => 'Xem khách hàng',
            'customers.create' => 'Tạo khách hàng',
            'customers.update' => 'Cập nhật khách hàng',
            'customers.status' => 'Thay đổi trạng thái khách hàng',
            'customers.manage-contacts' => 'Quản lý liên hệ khách hàng',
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
