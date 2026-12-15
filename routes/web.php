<?php

use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\CustomerContactController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DepartmentController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\EquipmentAssetController;
use App\Http\Controllers\EquipmentCatalogController;
use App\Http\Controllers\EventAssignmentController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\EventScheduleController;
use App\Http\Controllers\EventTaskController;
use App\Http\Controllers\PayConfigurationController;
use App\Http\Controllers\PayrollAdjustmentController;
use App\Http\Controllers\PayrollCalculationController;
use App\Http\Controllers\PayrollPeriodController;
use App\Http\Controllers\PositionController;
use App\Http\Controllers\RoleManagementController;
use App\Http\Controllers\Teams\TeamInvitationController;
use App\Http\Controllers\TimesheetController;
use App\Http\Controllers\UserManagementController;
use App\Http\Controllers\VenueController;
use App\Http\Controllers\WarehouseController;
use App\Models\Customer;
use App\Models\Department;
use App\Models\Employee;
use App\Models\EquipmentAsset;
use App\Models\Event;
use App\Models\Position;
use App\Models\User;
use App\Models\Venue;
use App\Models\Warehouse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::inertia('/', 'Welcome')->name('home');

Route::get('dashboard', DashboardController::class)->middleware('auth')->name('dashboard');

Route::middleware(['auth'])->group(function () {
    Route::get('workspace/attendance', function (Request $request) {
        abort_unless($request->user()->hasPermissionScope('attendance.view-own', 'SELF'), 403);

        return Inertia::render('attendance/Index');
    })->name('workspace.attendance');
    Route::get('workspace/attendance-history', function (Request $request) {
        abort_unless($request->user()->hasPermissionScope('attendance.view-own', 'SELF'), 403);

        return Inertia::render('attendance/History');
    })->name('workspace.attendance-history');
    Route::get('workspace/attendance-adjustments', function (Request $request) {
        abort_unless($request->user()->hasPermissionScope('attendance-adjustments.view-own', 'SELF') || $request->user()->hasPermissionScope('attendance-adjustments.create', 'SELF'), 403);

        return Inertia::render('attendance/Adjustments');
    })->name('workspace.attendance-adjustments');
    Route::get('workspace/attendance-management', function (Request $request) {
        abort_unless(! empty($request->user()->effectivePermissions()['attendance.view']), 403);

        return Inertia::render('attendance/Management');
    })->name('workspace.attendance-management');
    Route::get('workspace/work-types', function (Request $request) {
        abort_unless($request->user()->hasPermissionScope('work-types.view', 'ALL'), 403);

        return Inertia::render('attendance/WorkTypes');
    })->name('workspace.work-types');
    Route::get('workspace/attendance-adjustments-management', function (Request $request) {
        abort_unless(array_intersect($request->user()->effectivePermissions()['attendance-adjustments.view'] ?? [], ['ALL', 'MANAGED', 'SELF']), 403);

        return Inertia::render('attendance/AdjustmentManagement');
    })->name('workspace.attendance-adjustments-management');
    Route::get('workspace/pay-configuration', function (Request $request) {
        abort_unless($request->user()->hasPermissionScope('pay-policies.view', 'ALL') || $request->user()->hasPermissionScope('pay-rates.view', 'ALL'), 403);

        return Inertia::render('payroll/Configuration');
    })->name('workspace.pay-configuration');
    Route::get('workspace/payroll-calculations', function (Request $request) {
        abort_unless($request->user()->hasPermissionScope('payroll-calculations.view', 'ALL') || $request->user()->hasPermissionScope('payroll-calculations.calculate', 'ALL'), 403);

        return Inertia::render('payroll/Calculations');
    })->name('workspace.payroll-calculations');
    Route::get('workspace/payroll-periods', function (Request $request) {
        abort_unless($request->user()->hasPermissionScope('payroll-periods.view', 'ALL'), 403);

        return Inertia::render('payroll/Periods');
    })->name('workspace.payroll-periods');
    Route::get('workspace/equipment-catalog', function (Request $request) {
        abort_unless($request->user()->hasPermissionScope('equipment-types.view', 'ALL') || $request->user()->hasPermissionScope('equipment-categories.view', 'ALL'), 403);

        return Inertia::render('equipment/Catalog');
    })->name('workspace.equipment-catalog');
    Route::get('workspace/warehouses', function (Request $request) {
        abort_unless($request->user()->hasPermissionScope('warehouses.view', 'ALL') || $request->user()->hasPermissionScope('warehouses.view', 'ASSIGNED') || $request->user()->hasPermissionScope('warehouses.view', 'MANAGED'), 403);

        return Inertia::render('warehouse/Index');
    })->name('workspace.warehouses');
    Route::get('workspace/warehouses/{warehouse}', function (Request $request, Warehouse $warehouse) {
        abort_unless($request->user()->hasPermissionScope('warehouses.view-detail', 'ALL') || $request->user()->hasPermissionScope('warehouses.view-detail', 'ASSIGNED') || $request->user()->hasPermissionScope('warehouses.view-detail', 'MANAGED'), 403);

        return Inertia::render('warehouse/Profile', ['warehouseId' => $warehouse->id]);
    })->name('workspace.warehouses.show');
    Route::get('workspace/warehouse-locations', function (Request $request) {
        abort_unless($request->user()->hasPermissionScope('warehouse-locations.view', 'ALL') || $request->user()->hasPermissionScope('warehouse-locations.view', 'ASSIGNED') || $request->user()->hasPermissionScope('warehouse-locations.view', 'MANAGED'), 403);

        return Inertia::render('warehouse/Locations');
    })->name('workspace.warehouse-locations');
    Route::get('workspace/equipment-assets', function (Request $request) {
        abort_unless($request->user()->hasPermissionScope('equipment-assets.view', 'ALL'), 403);

        return Inertia::render('equipment/Assets');
    })->name('workspace.equipment-assets');
    Route::get('workspace/equipment-assets/scan', function (Request $request) {
        abort_unless($request->user()->hasPermissionScope('equipment-qr.scan', 'ALL'), 403);

        return Inertia::render('equipment/AssetScan');
    })->name('workspace.equipment-assets.scan');
    Route::get('workspace/equipment-assets/{asset}', function (Request $request, EquipmentAsset $asset) {
        abort_unless($request->user()->hasPermissionScope('equipment-assets.view-detail', 'ALL'), 403);

        return Inertia::render('equipment/AssetProfile', ['assetId' => $asset->id]);
    })->whereNumber('asset')->name('workspace.equipment-assets.show');
    Route::get('workspace/my-timesheet', function (Request $request) {
        abort_unless($request->user()->hasPermissionScope('timesheets.view-own', 'SELF') || $request->user()->hasPermissionScope('timesheets.view-own', 'ALL'), 403);

        return Inertia::render('timesheets/MyTimesheet');
    })->name('workspace.my-timesheet');
    Route::get('workspace/my-earnings', function (Request $request) {
        abort_unless($request->user()->hasPermissionScope('earnings.view-own', 'SELF') || $request->user()->hasPermissionScope('earnings.view-own', 'ALL'), 403);

        return Inertia::render('timesheets/MyEarnings');
    })->name('workspace.my-earnings');
    Route::get('workspace/timesheets', function (Request $request) {
        abort_unless($request->user()->hasPermissionScope('timesheets.view', 'ALL'), 403);

        return Inertia::render('timesheets/Management');
    })->name('workspace.timesheets');
    Route::get('workspace/timesheet-issues', function (Request $request) {
        abort_unless($request->user()->hasPermissionScope('timesheets.view', 'ALL'), 403);

        return Inertia::render('timesheets/Issues');
    })->name('workspace.timesheet-issues');
    Route::get('management/attendance/current', [AttendanceController::class, 'current'])->name('management.attendance.current');
    Route::get('management/timesheets/my', [TimesheetController::class, 'own'])->name('management.timesheets.my');
    Route::get('management/timesheets/my-earnings', [TimesheetController::class, 'ownEarnings'])->name('management.timesheets.my-earnings');
    Route::get('management/payroll/periods', [PayrollPeriodController::class, 'index'])->name('management.payroll.periods.index');
    Route::post('management/payroll/periods', [PayrollPeriodController::class, 'store'])->name('management.payroll.periods.store');
    Route::get('management/payroll/periods/{period}', [PayrollPeriodController::class, 'show'])->name('management.payroll.periods.show');
    Route::post('management/payroll/periods/{period}/reconcile', [PayrollPeriodController::class, 'reconcile'])->name('management.payroll.periods.reconcile');
    Route::post('management/payroll/periods/{period}/calculate', [PayrollPeriodController::class, 'calculate'])->name('management.payroll.periods.calculate');
    Route::post('management/payroll/periods/{period}/approve', [PayrollPeriodController::class, 'approve'])->name('management.payroll.periods.approve');
    Route::post('management/payroll/periods/{period}/lock', [PayrollPeriodController::class, 'lock'])->name('management.payroll.periods.lock');
    Route::get('management/payroll/periods/{period}/export', [PayrollPeriodController::class, 'export'])->name('management.payroll.periods.export');
    Route::get('management/payroll/periods/{period}/payments', [PayrollPeriodController::class, 'payments'])->name('management.payroll.periods.payments');
    Route::post('management/payroll/periods/{period}/payments', [PayrollPeriodController::class, 'recordPayment'])->name('management.payroll.periods.payments.store');
    Route::get('management/equipment/categories', [EquipmentCatalogController::class, 'categories'])->name('management.equipment.categories.index');
    Route::post('management/equipment/categories', [EquipmentCatalogController::class, 'storeCategory'])->name('management.equipment.categories.store');
    Route::put('management/equipment/categories/{category}', [EquipmentCatalogController::class, 'updateCategory'])->name('management.equipment.categories.update');
    Route::patch('management/equipment/categories/{category}/status', [EquipmentCatalogController::class, 'categoryStatus'])->name('management.equipment.categories.status');
    Route::get('management/equipment/units', [EquipmentCatalogController::class, 'units'])->name('management.equipment.units.index');
    Route::post('management/equipment/units', [EquipmentCatalogController::class, 'storeUnit'])->name('management.equipment.units.store');
    Route::put('management/equipment/units/{unit}', [EquipmentCatalogController::class, 'updateUnit'])->name('management.equipment.units.update');
    Route::patch('management/equipment/units/{unit}/status', [EquipmentCatalogController::class, 'unitStatus'])->name('management.equipment.units.status');
    Route::get('management/equipment/types', [EquipmentCatalogController::class, 'types'])->name('management.equipment.types.index');
    Route::post('management/equipment/types', [EquipmentCatalogController::class, 'storeType'])->name('management.equipment.types.store');
    Route::get('management/equipment/types/{type}', [EquipmentCatalogController::class, 'showType'])->name('management.equipment.types.show');
    Route::put('management/equipment/types/{type}', [EquipmentCatalogController::class, 'updateType'])->name('management.equipment.types.update');
    Route::patch('management/equipment/types/{type}/status', [EquipmentCatalogController::class, 'typeStatus'])->name('management.equipment.types.status');
    Route::post('management/equipment/types/{type}/image', [EquipmentCatalogController::class, 'typeImage'])->name('management.equipment.types.image');
    Route::delete('management/equipment/types/{type}/image', [EquipmentCatalogController::class, 'deleteTypeImage'])->name('management.equipment.types.image.delete');
    Route::get('management/equipment/kits', [EquipmentCatalogController::class, 'kits'])->name('management.equipment.kits.index');
    Route::post('management/equipment/kits', [EquipmentCatalogController::class, 'storeKit'])->name('management.equipment.kits.store');
    Route::get('management/equipment/kits/{kit}', [EquipmentCatalogController::class, 'showKit'])->name('management.equipment.kits.show');
    Route::put('management/equipment/kits/{kit}', [EquipmentCatalogController::class, 'updateKit'])->name('management.equipment.kits.update');
    Route::patch('management/equipment/kits/{kit}/status', [EquipmentCatalogController::class, 'kitStatus'])->name('management.equipment.kits.status');
    Route::get('management/warehouses', [WarehouseController::class, 'index'])->name('management.warehouses.index');
    Route::get('management/warehouses/stats', [WarehouseController::class, 'stats'])->name('management.warehouses.stats');
    Route::post('management/warehouses', [WarehouseController::class, 'store'])->name('management.warehouses.store');
    Route::get('management/warehouses/{warehouse}', [WarehouseController::class, 'show'])->name('management.warehouses.show');
    Route::get('management/warehouses/{warehouse}/activity', [WarehouseController::class, 'activity'])->name('management.warehouses.activity');
    Route::put('management/warehouses/{warehouse}', [WarehouseController::class, 'update'])->name('management.warehouses.update');
    Route::patch('management/warehouses/{warehouse}/status', [WarehouseController::class, 'status'])->name('management.warehouses.status');
    Route::get('management/warehouses/{warehouse}/locations', [WarehouseController::class, 'locations'])->name('management.warehouses.locations.index');
    Route::post('management/warehouses/{warehouse}/locations', [WarehouseController::class, 'storeLocation'])->name('management.warehouses.locations.store');
    Route::get('management/warehouses/{warehouse}/staff', [WarehouseController::class, 'staff'])->name('management.warehouses.staff.index');
    Route::post('management/warehouses/{warehouse}/staff', [WarehouseController::class, 'assignStaff'])->name('management.warehouses.staff.store');
    Route::put('management/warehouse-locations/{location}', [WarehouseController::class, 'updateLocation'])->name('management.warehouse-locations.update');
    Route::patch('management/warehouse-locations/{location}/status', [WarehouseController::class, 'locationStatus'])->name('management.warehouse-locations.status');
    Route::patch('management/warehouse-staff/{assignment}/end', [WarehouseController::class, 'endStaff'])->name('management.warehouse-staff.end');
    Route::put('management/warehouse-staff/{assignment}', [WarehouseController::class, 'updateStaff'])->name('management.warehouse-staff.update');
    Route::get('management/equipment-assets', [EquipmentAssetController::class, 'index'])->name('management.equipment-assets.index');
    Route::post('management/equipment-assets', [EquipmentAssetController::class, 'store'])->name('management.equipment-assets.store');
    Route::post('management/equipment-assets/bulk', [EquipmentAssetController::class, 'bulkStore'])->name('management.equipment-assets.bulk');
    Route::get('management/equipment-assets/{asset}', [EquipmentAssetController::class, 'show'])->whereNumber('asset')->name('management.equipment-assets.show');
    Route::put('management/equipment-assets/{asset}', [EquipmentAssetController::class, 'update'])->whereNumber('asset')->name('management.equipment-assets.update');
    Route::get('management/equipment-assets/{asset}/qr', [EquipmentAssetController::class, 'qr'])->whereNumber('asset')->name('management.equipment-assets.qr');
    Route::post('management/equipment-assets/{asset}/image', [EquipmentAssetController::class, 'image'])->whereNumber('asset')->name('management.equipment-assets.image');
    Route::delete('management/equipment-assets/{asset}/image', [EquipmentAssetController::class, 'deleteImage'])->whereNumber('asset')->name('management.equipment-assets.image.delete');
    Route::post('management/equipment-assets/scan', [EquipmentAssetController::class, 'scan'])->name('management.equipment-assets.scan');
    Route::get('management/equipment-types/{type}/qr', [EquipmentAssetController::class, 'typeQr'])->name('management.equipment-types.qr');
    Route::get('management/payroll/payslip', [PayrollPeriodController::class, 'ownPayslip'])->name('management.payroll.payslip.own');
    Route::get('management/payroll/periods/{period}/adjustments', [PayrollAdjustmentController::class, 'index'])->name('management.payroll.adjustments.index');
    Route::post('management/payroll/periods/{period}/adjustments', [PayrollAdjustmentController::class, 'store'])->name('management.payroll.adjustments.store');
    Route::patch('management/payroll/adjustments/{adjustment}', [PayrollAdjustmentController::class, 'approve'])->name('management.payroll.adjustments.approve');
    Route::get('management/timesheets', [TimesheetController::class, 'management'])->name('management.timesheets.index');
    Route::get('management/timesheets/issues', [TimesheetController::class, 'issues'])->name('management.timesheets.issues');
    Route::get('management/timesheets/{employee}', [TimesheetController::class, 'employee'])->name('management.timesheets.employee');
    Route::get('management/events/{event}/labor-costs', [TimesheetController::class, 'eventLaborCost'])->name('management.events.labor-costs');
    Route::get('management/attendance/history', [AttendanceController::class, 'history'])->name('management.attendance.history');
    Route::get('management/attendance/history/{record}', [AttendanceController::class, 'ownDetail'])->name('management.attendance.detail');
    Route::post('management/attendance/check-in', [AttendanceController::class, 'checkIn'])->name('management.attendance.check-in');
    Route::post('management/attendance/check-out', [AttendanceController::class, 'checkOut'])->name('management.attendance.check-out');
    Route::get('management/attendance/adjustments', [AttendanceController::class, 'adjustments'])->name('management.attendance.adjustments');
    Route::post('management/attendance/adjustments', [AttendanceController::class, 'adjust'])->name('management.attendance.adjust');
    Route::get('management/attendance/adjustments-management', [AttendanceController::class, 'managementAdjustments'])->name('management.attendance.adjustments-management');
    Route::get('management/attendance/adjustments/{adjustment}', [AttendanceController::class, 'adjustmentDetail'])->name('management.attendance.adjustment-detail');
    Route::get('management/attendance/records', [AttendanceController::class, 'management'])->name('management.attendance.records');
    Route::get('management/attendance/records/{record}', [AttendanceController::class, 'managementDetail'])->name('management.attendance.records-detail');
    Route::get('management/attendance/records/{record}/approval-history', [AttendanceController::class, 'approvalHistory'])->name('management.attendance.approval-history');
    Route::post('management/attendance/records/{record}/confirm', [AttendanceController::class, 'confirm'])->name('management.attendance.confirm');
    Route::post('management/attendance/records/{record}/approve', [AttendanceController::class, 'approve'])->name('management.attendance.approve');
    Route::post('management/attendance/records/batch-confirm', [AttendanceController::class, 'batchConfirm'])->name('management.attendance.batch-confirm');
    Route::post('management/attendance/adjustments/{adjustment}/approval', [AttendanceController::class, 'adjustmentApproval'])->name('management.attendance.adjustment-approval');
    Route::get('management/events/{event}/attendance-settings', [AttendanceController::class, 'settings'])->name('management.events.attendance-settings.show');
    Route::get('management/events/{event}/attendance-verification', [AttendanceController::class, 'verificationMethod'])->name('management.events.attendance-verification');
    Route::put('management/events/{event}/attendance-settings', [AttendanceController::class, 'updateSettings'])->name('management.events.attendance-settings.update');
    Route::post('management/events/{event}/attendance-settings/qr', [AttendanceController::class, 'createQr'])->name('management.events.attendance-settings.qr');
    Route::get('management/events/{event}/attendance-settings/qr', [AttendanceController::class, 'qrCodes'])->name('management.events.attendance-settings.qr.list');
    Route::patch('management/events/{event}/attendance-settings/qr/{qrCode}/revoke', [AttendanceController::class, 'revokeQr'])->name('management.events.attendance-settings.qr.revoke');
    Route::get('management/pay/rates', [PayConfigurationController::class, 'rates'])->name('management.pay.rates');
    Route::get('management/pay/rates/{employee}/history', [PayConfigurationController::class, 'rateHistory'])->name('management.pay.rates.history');
    Route::post('management/pay/rates', [PayConfigurationController::class, 'saveRate'])->name('management.pay.rates.store');
    Route::put('management/pay/rates/{rate}', [PayConfigurationController::class, 'saveRate'])->name('management.pay.rates.update');
    Route::get('management/pay/policies', [PayConfigurationController::class, 'policies'])->name('management.pay.policies');
    Route::post('management/pay/policies', [PayConfigurationController::class, 'savePolicy'])->name('management.pay.policies.store');
    Route::put('management/pay/policies/{policy}', [PayConfigurationController::class, 'savePolicy'])->name('management.pay.policies.update');
    Route::post('management/pay/policies/versions/{version}/publish', [PayConfigurationController::class, 'publish'])->name('management.pay.policies.versions.publish');
    Route::post('management/pay/policies/versions/{version}/bands', [PayConfigurationController::class, 'timeBand'])->name('management.pay.policies.bands.store');
    Route::put('management/pay/policies/versions/{version}/bands/{band}', [PayConfigurationController::class, 'timeBand'])->name('management.pay.policies.bands.update');
    Route::post('management/pay/preview', [PayConfigurationController::class, 'preview'])->name('management.pay.preview');
    Route::get('management/pay/catalogs', [PayConfigurationController::class, 'catalogs'])->name('management.pay.catalogs');
    Route::post('management/pay/overtime', [PayConfigurationController::class, 'saveOvertime'])->name('management.pay.overtime.store');
    Route::put('management/pay/overtime/{policy}', [PayConfigurationController::class, 'saveOvertime'])->name('management.pay.overtime.update');
    Route::post('management/pay/bonus', [PayConfigurationController::class, 'saveBonus'])->name('management.pay.bonus.store');
    Route::put('management/pay/bonus/{policy}', [PayConfigurationController::class, 'saveBonus'])->name('management.pay.bonus.update');
    Route::post('management/pay/allowances', [PayConfigurationController::class, 'saveAllowance'])->name('management.pay.allowances.store');
    Route::put('management/pay/allowances/{policy}', [PayConfigurationController::class, 'saveAllowance'])->name('management.pay.allowances.update');
    Route::get('management/payroll/calculations', [PayrollCalculationController::class, 'index'])->name('management.payroll.calculations');
    Route::get('management/payroll/calculations/{calculation}', [PayrollCalculationController::class, 'show'])->name('management.payroll.calculations.show');
    Route::post('management/payroll/calculations', [PayrollCalculationController::class, 'calculate'])->name('management.payroll.calculations.calculate');
    Route::post('management/payroll/calculations/batch', [PayrollCalculationController::class, 'batch'])->name('management.payroll.calculations.batch');
    Route::post('management/payroll/calculations/{calculation}/recalculate', [PayrollCalculationController::class, 'recalculate'])->name('management.payroll.calculations.recalculate');
    Route::get('management/work-types', [AttendanceController::class, 'workTypes'])->name('management.work-types.index');
    Route::post('management/work-types', [AttendanceController::class, 'saveWorkType'])->name('management.work-types.store');
    Route::put('management/work-types/{workType}', [AttendanceController::class, 'saveWorkType'])->name('management.work-types.update');
    Route::patch('management/work-types/{workType}/status', [AttendanceController::class, 'workTypeStatus'])->name('management.work-types.status');
    Route::get('workspace/assignments', function (Request $request) {
        abort_unless(! empty($request->user()->effectivePermissions()['event-assignments.view']), 403);

        return Inertia::render('work/Assignments');
    })->name('workspace.assignments');
    Route::get('workspace/tasks', function (Request $request) {
        abort_unless(! empty($request->user()->effectivePermissions()['event-tasks.view']), 403);

        return Inertia::render('work/Tasks', ['personal' => false]);
    })->name('workspace.tasks');
    Route::get('workspace/my-tasks', function (Request $request) {
        abort_unless($request->user()->hasPermissionScope('my-tasks.view', 'SELF'), 403);

        return Inertia::render('work/Tasks', ['personal' => true]);
    })->name('workspace.my-tasks');
    Route::get('workspace/my-schedule', function (Request $request) {
        abort_unless($request->user()->hasPermissionScope('my-schedule.view', 'SELF'), 403);

        return Inertia::render('work/MySchedule');
    })->name('workspace.my-schedule');
    Route::get('management/assignments', [EventAssignmentController::class, 'index'])->name('management.assignments.index');
    Route::post('management/events/{event}/assignments', [EventAssignmentController::class, 'store'])->name('management.events.assignments.store');
    Route::post('management/events/{event}/assignments/existing', [EventAssignmentController::class, 'existing'])->name('management.events.assignments.existing');
    Route::put('management/events/{event}/assignments/{assignment}', [EventAssignmentController::class, 'update'])->name('management.events.assignments.update');
    Route::put('management/events/{event}/assignments/{assignment}/schedules/{scheduleAssignment}', [EventAssignmentController::class, 'updateSchedule'])->name('management.events.assignments.schedules.update');
    Route::patch('management/events/{event}/assignments/{assignment}/schedules/{scheduleAssignment}/cancel', [EventAssignmentController::class, 'cancelSchedule'])->name('management.events.assignments.schedules.cancel');
    Route::get('management/events/{event}/assignments/{assignment}/activity', [EventAssignmentController::class, 'activity'])->name('management.events.assignments.activity');
    Route::patch('management/events/{event}/assignments/{assignment}/cancel', [EventAssignmentController::class, 'cancel'])->name('management.events.assignments.cancel');
    Route::get('management/tasks', [EventTaskController::class, 'index'])->name('management.tasks.index');
    Route::post('management/events/{event}/tasks', [EventTaskController::class, 'store'])->name('management.events.tasks.store');
    Route::get('management/events/{event}/tasks/{task}', [EventTaskController::class, 'show'])->name('management.events.tasks.show');
    Route::get('management/events/{event}/tasks/{task}/activity', [EventTaskController::class, 'activity'])->name('management.events.tasks.activity');
    Route::put('management/events/{event}/tasks/{task}', [EventTaskController::class, 'update'])->name('management.events.tasks.update');
    Route::patch('management/events/{event}/tasks/{task}/status', [EventTaskController::class, 'status'])->name('management.events.tasks.status');
    Route::get('management/my-tasks', [EventTaskController::class, 'mine'])->name('management.my-tasks.index');
    Route::get('management/my-schedule', [EventAssignmentController::class, 'mine'])->name('management.my-schedule.index');
    Route::patch('management/my-tasks/{task}/status', [EventTaskController::class, 'myStatus'])->name('management.my-tasks.status');
    Route::get('workspace/events', function () {
        Gate::authorize('viewAny', Event::class);

        return Inertia::render('events/Index');
    })->name('workspace.events');
    Route::get('workspace/event-calendar', function () {
        Gate::authorize('viewAny', Event::class);

        return Inertia::render('events/Calendar');
    })->name('workspace.event-calendar');
    Route::get('workspace/events/create', function () {
        Gate::authorize('create', Event::class);

        return Inertia::render('events/Form', ['eventId' => null]);
    })->name('workspace.events.create');
    Route::get('workspace/events/{event}/edit', function (Event $event) {
        Gate::authorize('update', $event);

        return Inertia::render('events/Form', ['eventId' => $event->id]);
    })->name('workspace.events.edit');
    Route::get('workspace/events/{event}', function (Event $event) {
        Gate::authorize('view', $event);

        return Inertia::render('events/Show', ['eventId' => $event->id]);
    })->name('workspace.events.show');
    Route::get('management/events', [EventController::class, 'index'])->name('management.events.index');
    Route::get('management/event-calendar', [EventController::class, 'calendar'])->name('management.event-calendar');
    Route::post('management/event-conflicts', [EventController::class, 'conflicts'])->name('management.event-conflicts');
    Route::post('management/events', [EventController::class, 'store'])->name('management.events.store');
    Route::get('management/events/{event}', [EventController::class, 'show'])->name('management.events.show');
    Route::put('management/events/{event}', [EventController::class, 'update'])->name('management.events.update');
    Route::post('management/events/{event}/conflicts', [EventController::class, 'conflicts'])->name('management.events.conflicts');
    Route::patch('management/events/{event}/status', [EventController::class, 'status'])->name('management.events.status');
    Route::put('management/events/{event}/locations', [EventController::class, 'locations'])->name('management.events.locations');
    Route::put('management/events/{event}/managers', [EventController::class, 'managers'])->name('management.events.managers');
    Route::get('management/events/{event}/activity', [EventController::class, 'activity'])->name('management.events.activity');
    Route::get('management/events/{event}/work-summary', [EventController::class, 'workSummary'])->name('management.events.work-summary');
    Route::get('management/events/{event}/status-history', [EventController::class, 'statusHistory'])->name('management.events.status-history');
    Route::get('management/events/{event}/schedules', [EventScheduleController::class, 'index'])->name('management.events.schedules.index');
    Route::post('management/events/{event}/schedule-conflicts', [EventScheduleController::class, 'conflicts'])->name('management.events.schedule-conflicts');
    Route::post('management/events/{event}/schedules', [EventScheduleController::class, 'store'])->name('management.events.schedules.store');
    Route::put('management/events/{event}/schedules/{schedule}', [EventScheduleController::class, 'update'])->name('management.events.schedules.update');
    Route::patch('management/events/{event}/schedules/{schedule}/cancel', [EventScheduleController::class, 'cancel'])->name('management.events.schedules.cancel');
    Route::get('workspace/venues', function () {
        Gate::authorize('viewAny', Venue::class);

        return Inertia::render('venues/Index');
    })->name('workspace.venues');
    Route::get('management/venues', [VenueController::class, 'index'])->name('management.venues.index');
    Route::post('management/venues', [VenueController::class, 'store'])->name('management.venues.store');
    Route::get('management/venues/{venue}', [VenueController::class, 'show'])->name('management.venues.show');
    Route::put('management/venues/{venue}', [VenueController::class, 'update'])->name('management.venues.update');
    Route::patch('management/venues/{venue}/status', [VenueController::class, 'status'])->name('management.venues.status');
    Route::get('workspace/departments', function () {
        Gate::authorize('viewAny', Department::class);

        return Inertia::render('personnel/Directory', ['kind' => 'departments']);
    })->name('workspace.departments');
    Route::get('workspace/employees', function () {
        Gate::authorize('viewAny', Employee::class);

        return Inertia::render('employees/Index');
    })->name('workspace.employees');
    Route::get('workspace/employees/create', function () {
        Gate::authorize('create', Employee::class);

        return Inertia::render('employees/Form', ['employeeId' => null]);
    })->name('workspace.employees.create');
    Route::get('workspace/employees/{employee}/edit', function (Employee $employee) {
        Gate::authorize('update', $employee);

        return Inertia::render('employees/Form', ['employeeId' => $employee->id]);
    })->name('workspace.employees.edit');
    Route::get('workspace/employees/{employee}', function (Employee $employee) {
        Gate::authorize('view', $employee);

        return Inertia::render('employees/Show', ['employeeId' => $employee->id]);
    })->name('workspace.employees.show');
    Route::get('workspace/positions', function () {
        Gate::authorize('viewAny', Position::class);

        return Inertia::render('personnel/Directory', ['kind' => 'positions']);
    })->name('workspace.positions');
    Route::get('workspace/customers', function () {
        Gate::authorize('viewAny', Customer::class);

        return Inertia::render('customers/Index');
    })->name('workspace.customers');
    Route::get('workspace/departments/{department}', function (Department $department) {
        Gate::authorize('view', $department);

        return Inertia::render('personnel/Show', ['kind' => 'departments', 'itemId' => $department->id]);
    })->name('workspace.departments.show');
    Route::get('workspace/positions/{position}', function (Position $position) {
        Gate::authorize('view', $position);

        return Inertia::render('personnel/Show', ['kind' => 'positions', 'itemId' => $position->id]);
    })->name('workspace.positions.show');
    Route::get('workspace/customers/create', function () {
        Gate::authorize('create', Customer::class);

        return Inertia::render('customers/Form', ['customerId' => null]);
    })->name('workspace.customers.create');
    Route::get('workspace/customers/{customer}/edit', function (Customer $customer) {
        Gate::authorize('update', $customer);

        return Inertia::render('customers/Form', ['customerId' => $customer->id]);
    })->name('workspace.customers.edit');
    Route::get('workspace/customers/{customer}', function (Customer $customer) {
        Gate::authorize('view', $customer);

        return Inertia::render('customers/Show', ['customerId' => $customer->id]);
    })->name('workspace.customers.show');
    Route::get('management/departments', [DepartmentController::class, 'index'])->name('management.departments.index');
    Route::get('management/employees', [EmployeeController::class, 'index'])->name('management.employees.index');
    Route::post('management/employees', [EmployeeController::class, 'store'])->name('management.employees.store');
    Route::post('management/employees/with-user', [EmployeeController::class, 'storeWithUser'])->name('management.employees.store-with-user');
    Route::post('management/employees/with-existing-user', [EmployeeController::class, 'storeWithExistingUser'])->name('management.employees.store-with-existing-user');
    Route::get('management/employee-accounts', [EmployeeController::class, 'availableUsers'])->name('management.employee-accounts.index');
    Route::get('management/employees/{employee}', [EmployeeController::class, 'show'])->name('management.employees.show');
    Route::put('management/employees/{employee}', [EmployeeController::class, 'update'])->name('management.employees.update');
    Route::patch('management/employees/{employee}/status', [EmployeeController::class, 'status'])->name('management.employees.status');
    Route::put('management/employees/{employee}/user', [EmployeeController::class, 'linkUser'])->name('management.employees.user');
    Route::post('management/employees/{employee}/user', [EmployeeController::class, 'createUser'])->name('management.employees.user.store');
    Route::get('management/employees/{employee}/activity', [EmployeeController::class, 'activity'])->name('management.employees.activity');
    Route::post('management/employees/{employee}/avatar', [EmployeeController::class, 'uploadAvatar'])->name('management.employees.avatar.upload');
    Route::get('management/employees/{employee}/avatar', [EmployeeController::class, 'avatar'])->name('management.employees.avatar');
    Route::post('management/departments', [DepartmentController::class, 'store'])->name('management.departments.store');
    Route::get('management/departments/{department}', [DepartmentController::class, 'show'])->name('management.departments.show');
    Route::put('management/departments/{department}', [DepartmentController::class, 'update'])->name('management.departments.update');
    Route::patch('management/departments/{department}/status', [DepartmentController::class, 'status'])->name('management.departments.status');
    Route::get('management/positions', [PositionController::class, 'index'])->name('management.positions.index');
    Route::post('management/positions', [PositionController::class, 'store'])->name('management.positions.store');
    Route::get('management/positions/{position}', [PositionController::class, 'show'])->name('management.positions.show');
    Route::put('management/positions/{position}', [PositionController::class, 'update'])->name('management.positions.update');
    Route::patch('management/positions/{position}/status', [PositionController::class, 'status'])->name('management.positions.status');
    Route::get('management/customers', [CustomerController::class, 'index'])->name('management.customers.index');
    Route::post('management/customers', [CustomerController::class, 'store'])->name('management.customers.store');
    Route::get('management/customers/{customer}', [CustomerController::class, 'show'])->name('management.customers.show');
    Route::put('management/customers/{customer}', [CustomerController::class, 'update'])->name('management.customers.update');
    Route::patch('management/customers/{customer}/status', [CustomerController::class, 'status'])->name('management.customers.status');
    Route::get('management/customers/{customer}/contacts', [CustomerContactController::class, 'index'])->name('management.customers.contacts.index');
    Route::post('management/customers/{customer}/contacts', [CustomerContactController::class, 'store'])->name('management.customers.contacts.store');
    Route::put('management/customers/{customer}/contacts/{contact}', [CustomerContactController::class, 'update'])->name('management.customers.contacts.update');
    Route::get('workspace/users', function () {
        Gate::authorize('viewAny', User::class);

        return Inertia::render('management/Users');
    })->name('workspace.users');
    Route::get('workspace/access', function (Request $request) {
        abort_unless($request->user()->hasPermissionScope('roles.view', 'ALL'), 403);

        return Inertia::render('management/Access');
    })->name('workspace.access');
    Route::get('management/users', [UserManagementController::class, 'index'])->name('management.users.index');
    Route::post('management/users', [UserManagementController::class, 'store'])->name('management.users.store');
    Route::get('management/users/{user}', [UserManagementController::class, 'show'])->name('management.users.show');
    Route::put('management/users/{user}', [UserManagementController::class, 'update'])->name('management.users.update');
    Route::patch('management/users/{user}/status', [UserManagementController::class, 'status'])->name('management.users.status');
    Route::put('management/users/{user}/roles', [UserManagementController::class, 'roles'])->name('management.users.roles');
    Route::put('management/users/{user}/password', [UserManagementController::class, 'password'])->name('management.users.password');
    Route::get('management/roles', [RoleManagementController::class, 'index'])->name('management.roles.index');
    Route::post('management/roles', [RoleManagementController::class, 'store'])->name('management.roles.store');
    Route::put('management/roles/{role}', [RoleManagementController::class, 'update'])->name('management.roles.update');
    Route::put('management/roles/{role}/permissions', [RoleManagementController::class, 'assignPermissions'])->name('management.roles.permissions');
    Route::get('management/permissions', [RoleManagementController::class, 'permissions'])->name('management.permissions.index');
    Route::post('invitations/{invitation}/accept', [TeamInvitationController::class, 'accept'])->name('invitations.accept');
    Route::delete('invitations/{invitation}', [TeamInvitationController::class, 'decline'])->name('invitations.decline');
});

require __DIR__.'/settings.php';
