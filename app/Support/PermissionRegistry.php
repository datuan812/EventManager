<?php

namespace App\Support;

use App\Models\Permission;

final class PermissionRegistry
{
    /** @return array<string, string> */
    private const MODULES = [
        'warehouses' => 'Quản lý kho', 'warehouse-locations' => 'Quản lý kho', 'warehouse-staff' => 'Quản lý kho',
        'equipment-assets' => 'Tài sản thiết bị', 'equipment-qr' => 'Tài sản thiết bị',
        'users' => 'Tài khoản', 'roles' => 'Vai trò & phân quyền', 'departments' => 'Nhân sự', 'positions' => 'Nhân sự', 'employees' => 'Nhân sự',
        'customers' => 'Khách hàng', 'venues' => 'Sự kiện', 'events' => 'Sự kiện', 'event-assignments' => 'Phân công & công việc', 'event-tasks' => 'Phân công & công việc',
        'my-tasks' => 'Phân công & công việc', 'my-schedule' => 'Phân công & công việc', 'attendance' => 'Chấm công', 'attendance-adjustments' => 'Duyệt công & điều chỉnh',
        'attendance-approvals' => 'Duyệt công & điều chỉnh', 'attendance-settings' => 'Chấm công', 'work-types' => 'Chấm công', 'pay-rates' => 'Tiền công & thu nhập',
        'pay-policies' => 'Tiền công & thu nhập', 'bonus-policies' => 'Tiền công & thu nhập', 'allowance-policies' => 'Tiền công & thu nhập', 'work-calendars' => 'Tiền công & thu nhập',
        'overtime-policies' => 'Tiền công & thu nhập', 'payroll-calculations' => 'Tiền công & thu nhập', 'payroll-preview' => 'Tiền công & thu nhập', 'payroll-periods' => 'Tiền công & thu nhập', 'payroll-records' => 'Tiền công & thu nhập', 'payroll-adjustments' => 'Tiền công & thu nhập', 'payroll-payments' => 'Tiền công & thu nhập', 'timesheets' => 'Tiền công & thu nhập',
        'earnings' => 'Tiền công & thu nhập', 'event-labor-costs' => 'Tiền công & thu nhập',
        'equipment-categories' => 'Quản lý thiết bị', 'equipment-units' => 'Quản lý thiết bị', 'equipment-types' => 'Quản lý thiết bị', 'equipment-kits' => 'Quản lý thiết bị',
    ];

    /** @return array<int, string> */
    public static function supportedScopes(string $code): array
    {
        return match (true) {
            in_array($code, ['attendance.check-in', 'attendance.check-out', 'attendance.view-own', 'attendance-adjustments.create', 'attendance-adjustments.view-own', 'attendance-adjustments.resubmit', 'my-tasks.view', 'my-tasks.status', 'my-schedule.view', 'timesheets.view-own', 'earnings.view-own', 'payroll-records.view-own'], true) => ['SELF'],
            $code === 'users.view' => ['SELF', 'ALL'],
            $code === 'employees.view' => ['SELF', 'MANAGED', 'ALL'],
            in_array($code, ['events.view'], true) => ['ASSIGNED', 'MANAGED', 'ALL'],
            in_array($code, ['event-assignments.view', 'event-tasks.view'], true) => ['SELF', 'ASSIGNED', 'MANAGED', 'ALL'],
            in_array($code, ['attendance.view', 'attendance.view-activity', 'attendance-adjustments.view', 'attendance-approvals.view'], true) => ['SELF', 'MANAGED', 'ALL'],
            str_starts_with($code, 'attendance-adjustments.') || in_array($code, ['attendance.confirm', 'attendance.approve', 'attendance.reject', 'attendance.request-correction', 'attendance.return-to-manager', 'attendance.assign-reviewer'], true) => ['MANAGED', 'ALL'],
            in_array($code, ['timesheets.view', 'timesheets.view-detail', 'earnings.view', 'earnings.view-detail', 'earnings.view-history', 'event-labor-costs.view'], true) => ['ALL'],
            str_starts_with($code, 'warehouses.') || str_starts_with($code, 'warehouse-locations.') || str_starts_with($code, 'warehouse-staff.') => ['ASSIGNED', 'MANAGED', 'ALL'],
            str_starts_with($code, 'equipment-assets.') || $code === 'equipment-qr.scan' => ['ALL'],
            default => ['ALL'],
        };
    }

    /** @return array<string, mixed> */
    public static function metadata(Permission $permission): array
    {
        [$module] = explode('.', $permission->code, 2);
        $scopes = self::supportedScopes($permission->code);

        return ['id' => $permission->id, 'key' => $permission->code, 'name' => $permission->name, 'description' => self::description($permission->name), 'module' => self::MODULES[$module] ?? 'Khác', 'supported_scopes' => $scopes, 'scope_descriptions' => array_combine($scopes, array_map(fn (string $scope): string => self::scopeDescription($scope), $scopes)), 'risk_level' => self::risk($permission->code)];
    }

    /** @return array<int, array<string, mixed>> */
    public static function all(): array
    {
        return Permission::orderBy('code')->get()->map(fn (Permission $permission): array => self::metadata($permission))->values()->all();
    }

    private static function description(string $name): string
    {
        return 'Cho phép '.mb_strtolower($name).'.';
    }

    private static function scopeDescription(string $scope): string
    {
        return ['NONE' => 'Không gắn đối tượng cụ thể.', 'SELF' => 'Chỉ dữ liệu của chính người dùng.', 'ASSIGNED' => 'Dữ liệu được phân công hợp lệ.', 'MANAGED' => 'Dữ liệu thuộc phạm vi quản lý.', 'ALL' => 'Dữ liệu trong phạm vi công ty.'][$scope];
    }

    private static function risk(string $code): string
    {
        return preg_match('/(roles|assign-roles|permissions|password|approve|recalculate|pay-rates|earnings\.view|payroll)/', $code) ? 'HIGH' : 'NORMAL';
    }
}
