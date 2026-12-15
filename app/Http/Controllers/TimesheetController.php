<?php

namespace App\Http\Controllers;

use App\Models\AttendanceRecord;
use App\Models\Employee;
use App\Models\Event;
use App\Models\PayrollCalculation;
use App\Models\PayrollCalculationItem;
use App\Models\PayrollPeriod;
use App\Services\TimesheetQueryService;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TimesheetController extends Controller
{
    public function own(Request $request, TimesheetQueryService $service): JsonResponse
    {
        abort_unless($request->user()->hasPermissionScope('timesheets.view-own', 'SELF') || $request->user()->hasPermissionScope('timesheets.view-own', 'ALL'), 403);
        $employee = $service->employeeForUser($request->user()->id);

        return response()->json($service->timesheet($employee, ...$this->period($request)));
    }

    public function ownEarnings(Request $request, TimesheetQueryService $service): JsonResponse
    {
        abort_unless($request->user()->hasPermissionScope('earnings.view-own', 'SELF') || $request->user()->hasPermissionScope('earnings.view-own', 'ALL'), 403);
        $employee = $service->employeeForUser($request->user()->id);

        [$from, $to] = $this->period($request);
        $earnings = $service->earnings($employee, $from, $to);
        $period = PayrollPeriod::where('status', 'LOCKED')->where('starts_at', $from)->where('ends_at', $to)->first();
        $official = $period?->records()->where('employee_id', $employee->id)->first();
        $earnings['official_payslip'] = $official ? ['period' => $period->only(['id', 'code', 'name', 'locked_at']), 'record' => $official->only(['approved_seconds', 'calculated_seconds', 'hourly_amount', 'bonus_amount', 'allowance_amount', 'total_amount', 'payment_status', 'snapshot'])] : null;

        return response()->json($earnings);
    }

    public function management(Request $request, TimesheetQueryService $service): JsonResponse
    {
        abort_unless($request->user()->hasPermissionScope('timesheets.view', 'ALL'), 403);
        $data = $request->validate(['month' => ['nullable', 'date_format:Y-m'], 'employee_id' => ['nullable', 'integer', 'exists:employees,id']]);
        [$from, $to] = $this->period($request);
        $query = Employee::with(['department:id,name', 'position:id,name'])->when($data['employee_id'] ?? null, fn ($q, $id) => $q->whereKey($id));
        $rows = $query->paginate(20)->through(fn (Employee $employee) => $service->timesheet($employee, $from, $to));

        return response()->json($rows);
    }

    public function employee(Request $request, Employee $employee, TimesheetQueryService $service): JsonResponse
    {
        abort_unless($request->user()->hasPermissionScope('timesheets.view-detail', 'ALL'), 403);
        [$from, $to] = $this->period($request);

        return response()->json(['timesheet' => $service->timesheet($employee, $from, $to), 'earnings' => $request->user()->hasPermissionScope('earnings.view-detail', 'ALL') ? $service->earnings($employee, $from, $to) : null]);
    }

    public function eventLaborCost(Request $request, Event $event): JsonResponse
    {
        abort_unless($request->user()->hasPermissionScope('event-labor-costs.view', 'ALL'), 403);
        [$from, $to] = $this->period($request);
        $records = $event->attendanceRecords()->where('starts_at', '<', $to)->where(function ($query) use ($from): void {
            $query->whereNull('ends_at')->orWhere('ends_at', '>', $from);
        });
        $approved = (clone $records)->where('status', 'APPROVED')->get();
        $seconds = $approved->sum(fn ($record) => $record->ends_at ? $record->starts_at->diffInSeconds($record->ends_at) : 0);
        $calculationIds = PayrollCalculation::query()->whereIn('employee_id', $approved->pluck('employee_id')->unique())->where('period_starts_at', '<=', $from)->where('period_ends_at', '>=', $to)->whereNotIn('status', ['STALE', 'SUPERSEDED', 'FAILED', 'ERROR'])->orderByDesc('id')->get()->unique('employee_id')->pluck('id');
        $amount = PayrollCalculationItem::whereIn('payroll_calculation_id', $calculationIds)->whereIn('attendance_record_id', $approved->pluck('id'))->sum('amount');

        return response()->json(['event' => $event->only(['id', 'name']), 'period' => ['from' => $from->toIso8601String(), 'to' => $to->toIso8601String()], 'employees' => $approved->pluck('employee_id')->unique()->count(), 'recorded_seconds' => (clone $records)->get()->sum(fn ($record) => $record->ends_at ? $record->starts_at->diffInSeconds($record->ends_at) : 0), 'approved_seconds' => $seconds, 'calculated_amount' => $amount, 'note' => 'Chỉ là khoản tiền đã xác định từ các phân đoạn; chưa phải tổng chi phí sự kiện.']);
    }

    public function issues(Request $request): JsonResponse
    {
        abort_unless($request->user()->hasPermissionScope('timesheets.view', 'ALL'), 403);
        $from = CarbonImmutable::now(config('app.timezone'))->startOfMonth()->utc();
        $to = $from->addMonth();
        $open = AttendanceRecord::with('employee:id,name,code')->whereNull('ends_at')->get()->map(fn ($record) => ['type' => 'OPEN_ATTENDANCE', 'employee' => $record->employee, 'record_id' => $record->id, 'message' => 'Khoảng làm việc chưa kết thúc.']);
        $pending = AttendanceRecord::with('employee:id,name,code')->whereIn('status', ['PENDING_MANAGER', 'MANAGER_CONFIRMED', 'PENDING_HR'])->where('starts_at', '<', $to)->where('starts_at', '>=', $from)->get()->map(fn ($record) => ['type' => 'PENDING_APPROVAL', 'employee' => $record->employee, 'record_id' => $record->id, 'message' => 'Bản ghi chấm công chưa được duyệt.']);
        $failed = PayrollCalculation::with('employee:id,name,code')->whereIn('status', ['FAILED', 'ERROR', 'STALE'])->latest()->limit(100)->get()->map(fn ($calculation) => ['type' => $calculation->status, 'employee' => $calculation->employee, 'calculation_id' => $calculation->id, 'message' => 'Kết quả tính tiền cần xử lý.', 'period' => [$calculation->period_starts_at, $calculation->period_ends_at]]);

        return response()->json(['data' => $open->concat($pending)->concat($failed)->values()]);
    }

    /** @return array{0: CarbonImmutable, 1: CarbonImmutable} */
    private function period(Request $request): array
    {
        $month = $request->query('month', now()->format('Y-m'));
        $from = CarbonImmutable::createFromFormat('Y-m-d H:i:s', $month.'-01 00:00:00', config('app.timezone'));

        return [$from->utc(), $from->addMonth()->utc()];
    }
}
