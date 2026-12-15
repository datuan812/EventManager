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
            'attendance.check-in' => 'Bắt đầu làm việc',
            'attendance.check-out' => 'Kết thúc làm việc',
            'attendance.view-own' => 'Xem chấm công của tôi',
            'attendance.view' => 'Xem chấm công',
            'attendance.view-activity' => 'Xem lịch sử hoạt động chấm công',
            'attendance-adjustments.create' => 'Gửi khai báo bổ sung',
            'attendance-adjustments.view-own' => 'Xem khai báo bổ sung của tôi',
            'attendance-adjustments.view' => 'Xem khai báo bổ sung',
            'work-types.view' => 'Xem loại công việc',
            'work-types.create' => 'Tạo loại công việc',
            'work-types.update' => 'Sửa loại công việc',
            'work-types.status' => 'Thay đổi trạng thái loại công việc',
            'attendance-settings.view' => 'Xem cấu hình chấm công',
            'attendance-settings.update' => 'Sửa cấu hình chấm công',
            'attendance-settings.manage-qr' => 'Quản lý mã QR chấm công',
            'attendance.confirm' => 'Xác nhận công',
            'attendance.approve' => 'Phê duyệt công',
            'attendance.request-correction' => 'Yêu cầu bổ sung công',
            'attendance.reject' => 'Từ chối công',
            'attendance.return-to-manager' => 'Trả về quản lý',
            'attendance.assign-reviewer' => 'Chỉ định người xác nhận',
            'attendance-approvals.view' => 'Xem lịch sử phê duyệt công',
            'attendance-adjustments.confirm' => 'Xác nhận khai báo bổ sung',
            'attendance-adjustments.approve' => 'Phê duyệt khai báo bổ sung',
            'attendance-adjustments.request-correction' => 'Yêu cầu bổ sung khai báo',
            'attendance-adjustments.reject' => 'Từ chối khai báo bổ sung',
            'attendance-adjustments.resubmit' => 'Gửi lại khai báo bổ sung',
            'pay-rates.view' => 'Xem đơn giá nhân viên',
            'pay-rates.create' => 'Tạo đơn giá nhân viên',
            'pay-rates.update' => 'Cập nhật đơn giá nhân viên',
            'pay-rates.view-history' => 'Xem lịch sử đơn giá',
            'pay-policies.view' => 'Xem chính sách tiền công',
            'pay-policies.create' => 'Tạo chính sách tiền công',
            'pay-policies.update' => 'Cập nhật chính sách tiền công',
            'pay-policies.publish' => 'Phát hành chính sách tiền công',
            'pay-policies.archive' => 'Lưu trữ chính sách tiền công',
            'pay-policies.assign' => 'Gán chính sách tiền công',
            'bonus-policies.view' => 'Xem chính sách Bonus',
            'bonus-policies.manage' => 'Quản lý chính sách Bonus',
            'allowance-policies.view' => 'Xem chính sách phụ cấp',
            'allowance-policies.manage' => 'Quản lý chính sách phụ cấp',
            'work-calendars.view' => 'Xem lịch ngày công',
            'work-calendars.manage' => 'Quản lý lịch ngày công',
            'overtime-policies.view' => 'Xem chính sách OT',
            'overtime-policies.manage' => 'Quản lý chính sách OT',
            'payroll-preview.use' => 'Mô phỏng tiền công',
            'payroll-calculations.view' => 'Xem kết quả tính tiền công',
            'payroll-calculations.calculate' => 'Chạy tính tiền công',
            'payroll-calculations.recalculate' => 'Tính lại tiền công',
            'payroll-calculations.view-detail' => 'Xem chi tiết kết quả tiền công',
            'payroll-calculations.view-history' => 'Xem lịch sử tính tiền công',
            'timesheets.view-own' => 'Xem bảng công của tôi',
            'timesheets.view' => 'Quản lý bảng công',
            'timesheets.view-detail' => 'Xem chi tiết bảng công',
            'earnings.view-own' => 'Xem thu nhập của tôi',
            'earnings.view' => 'Xem thu nhập nhân viên',
            'earnings.view-detail' => 'Xem chi tiết thu nhập',
            'earnings.view-history' => 'Xem lịch sử thu nhập',
            'event-labor-costs.view' => 'Xem chi phí nhân sự sự kiện',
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
