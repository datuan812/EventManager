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
            'events.view' => 'Xem sự kiện',
            'events.create' => 'Tạo sự kiện',
            'events.update' => 'Cập nhật sự kiện',
            'events.status' => 'Thay đổi trạng thái sự kiện',
            'events.cancel' => 'Hủy sự kiện',
            'events.manage-locations' => 'Quản lý địa điểm sự kiện',
            'events.manage-schedules' => 'Quản lý lịch trình sự kiện',
            'events.manage-managers' => 'Quản lý người phụ trách sự kiện',
            'events.view-activity' => 'Xem hoạt động sự kiện',
            'venues.view' => 'Xem địa điểm',
            'venues.create' => 'Tạo địa điểm',
            'venues.update' => 'Cập nhật địa điểm',
            'venues.status' => 'Thay đổi trạng thái địa điểm',
            'event-assignments.view' => 'Xem phân công nhân sự',
            'event-assignments.create' => 'Tạo phân công nhân sự',
            'event-assignments.update' => 'Cập nhật phân công nhân sự',
            'event-assignments.cancel' => 'Hủy phân công nhân sự',
            'event-tasks.view' => 'Xem công việc sự kiện',
            'event-tasks.create' => 'Tạo công việc sự kiện',
            'event-tasks.update' => 'Cập nhật công việc sự kiện',
            'event-tasks.assign' => 'Giao công việc',
            'event-tasks.status' => 'Cập nhật trạng thái công việc',
            'event-tasks.cancel' => 'Hủy công việc',
            'event-tasks.view-activity' => 'Xem lịch sử công việc',
            'my-tasks.view' => 'Xem công việc của tôi',
            'my-tasks.status' => 'Cập nhật công việc của tôi',
            'my-schedule.view' => 'Xem lịch làm việc của tôi',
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
