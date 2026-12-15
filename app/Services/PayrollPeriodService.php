<?php

namespace App\Services;

use App\Models\AttendanceAdjustment;
use App\Models\AttendanceRecord;
use App\Models\AuditLog;
use App\Models\PayrollCalculation;
use App\Models\PayrollPeriod;
use App\Models\PayrollPeriodRecord;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PayrollPeriodService
{
    public function create(User $actor, int $year, int $month, ?string $notes = null): PayrollPeriod
    {
        abort_unless($actor->hasPermissionScope('payroll-periods.create', 'ALL'), 403);
        $from = CarbonImmutable::create($year, $month, 1, 0, 0, 0, config('app.timezone'));
        if (PayrollPeriod::where('year', $year)->where('month', $month)->exists()) {
            throw ValidationException::withMessages(['month' => 'Kỳ công tháng này đã tồn tại.']);
        }
        $period = PayrollPeriod::create(['code' => sprintf('PAY-%04d-%02d', $year, $month), 'name' => sprintf('Kỳ công tháng %02d/%04d', $month, $year), 'year' => $year, 'month' => $month, 'starts_at' => $from->utc(), 'ends_at' => $from->addMonth()->utc(), 'created_by' => $actor->id, 'notes' => $notes]);
        $this->audit($actor, $period, 'payroll.period_created');

        return $period;
    }

    /** @return array{blocking: array<int, array<string, mixed>>, warnings: array<int, array<string, mixed>>, records: int} */
    public function reconcile(PayrollPeriod $period): array
    {
        if ($period->status === 'LOCKED') {
            return ['blocking' => [], 'warnings' => [], 'records' => $period->records()->count()];
        }
        if ($period->status !== 'LOCKED') {
            $this->syncRecords($period);
        }
        $blocking = [];
        $warnings = [];
        $records = AttendanceRecord::with('employee:id,name,code')->where('starts_at', '<', $period->ends_at)->where(function ($query) use ($period): void {
            $query->whereNull('ends_at')->orWhere('ends_at', '>', $period->starts_at);
        })->get();
        foreach ($records as $record) {
            $context = ['employee' => $record->employee?->only(['id', 'name', 'code']), 'record_id' => $record->id, 'period' => [$period->starts_at, $period->ends_at]];
            if (! $record->ends_at) {
                $blocking[] = [...$context, 'code' => 'OPEN_ATTENDANCE', 'message' => 'Khoảng làm việc chưa kết thúc.'];
            }
            if ($record->status !== 'APPROVED') {
                $blocking[] = [...$context, 'code' => 'ATTENDANCE_NOT_APPROVED', 'message' => 'Bản ghi chưa được HR duyệt.'];
            }
            if ($record->ends_at && $record->ends_at <= $record->starts_at) {
                $blocking[] = [...$context, 'code' => 'INVALID_TIME', 'message' => 'Khoảng thời gian không hợp lệ.'];
            }
        }
        foreach ($records->whereNotNull('ends_at')->groupBy('employee_id') as $employeeRecords) {
            $ordered = $employeeRecords->sortBy('starts_at')->values();
            for ($index = 1; $index < $ordered->count(); $index++) {
                if ($ordered[$index]->starts_at < $ordered[$index - 1]->ends_at) {
                    $blocking[] = ['employee' => $ordered[$index]->employee?->only(['id', 'name', 'code']), 'record_id' => $ordered[$index]->id, 'code' => 'ATTENDANCE_OVERLAP', 'message' => 'Các khoảng làm việc bị chồng lấn.'];
                }
            }
        }
        $pendingAdjustments = AttendanceAdjustment::with('employee:id,name,code')->where('status', 'PENDING')->where('starts_at', '<', $period->ends_at)->where(function ($query) use ($period): void {
            $query->whereNull('ends_at')->orWhere('ends_at', '>', $period->starts_at);
        })->get();
        foreach ($pendingAdjustments as $adjustment) {
            $blocking[] = ['employee' => $adjustment->employee?->only(['id', 'name', 'code']), 'adjustment_id' => $adjustment->id, 'code' => 'PENDING_ATTENDANCE_ADJUSTMENT', 'message' => 'Có yêu cầu điều chỉnh chấm công đang chờ xử lý.'];
        }
        foreach ($period->records()->with('employee')->get() as $record) {
            if (! $record->payroll_calculation_id) {
                $blocking[] = ['employee' => $record->employee?->only(['id', 'name', 'code']), 'code' => 'PAYROLL_NOT_CALCULATED', 'message' => 'Chưa có kết quả tính tiền bao phủ kỳ.'];
            }
            if ($record->status === 'PROVISIONAL') {
                $blocking[] = ['employee' => $record->employee?->only(['id', 'name', 'code']), 'code' => 'PAYROLL_PROVISIONAL', 'message' => 'Kết quả còn khoản chưa xác định.'];
            }
        }
        if ($period->records()->count() === 0) {
            $blocking[] = ['code' => 'NO_EMPLOYEES', 'message' => 'Kỳ công chưa có nhân viên phát sinh giờ đã duyệt.'];
        }
        $stale = $period->records()->whereIn('status', ['STALE', 'FAILED', 'ERROR'])->count();
        if ($stale) {
            $blocking[] = ['code' => 'STALE_OR_FAILED', 'message' => "Có {$stale} kết quả lỗi thời hoặc thất bại."];
        }

        return ['blocking' => $blocking, 'warnings' => $warnings, 'records' => $period->records()->count()];
    }

    public function calculate(User $actor, PayrollPeriod $period, PayrollCalculationService $calculator): array
    {
        abort_unless($actor->hasPermissionScope('payroll-periods.calculate', 'ALL'), 403);
        abort_if($period->status === 'LOCKED', 409, 'Kỳ công đã khóa.');
        $period->update(['status' => 'REVIEWING']);
        $this->syncRecords($period);
        $results = [];
        foreach ($period->records()->pluck('employee_id') as $employeeId) {
            try {
                $result = $calculator->calculate($actor, $employeeId, $period->starts_at->toIso8601String(), $period->ends_at->toIso8601String());
                $results[] = ['employee_id' => $employeeId, 'status' => $result->status, 'id' => $result->id];
            } catch (\Throwable $exception) {
                $results[] = ['employee_id' => $employeeId, 'status' => 'FAILED', 'message' => $exception->getMessage()];
            }
        }
        $this->syncRecords($period);
        $this->audit($actor, $period, 'payroll.period_calculated', ['results' => $results]);

        return ['results' => $results, 'reconciliation' => $this->reconcile($period)];
    }

    public function approve(User $actor, PayrollPeriod $period): PayrollPeriod
    {
        abort_unless($actor->hasPermissionScope('payroll-periods.approve', 'ALL'), 403);
        abort_unless($period->status === 'REVIEWING', 409, 'Kỳ công chưa ở trạng thái đối soát.');
        $check = $this->reconcile($period);
        if ($check['blocking'] !== []) {
            throw ValidationException::withMessages(['period' => 'Kỳ công còn lỗi chặn xác nhận.']);
        }
        abort_if($period->status === 'LOCKED', 409, 'Kỳ công đã khóa.');
        $period->update(['status' => 'APPROVED', 'confirmed_by' => $actor->id, 'confirmed_at' => now(), 'version' => $period->version + 1]);
        $this->audit($actor, $period, 'payroll.period_approved');

        return $period->refresh();
    }

    public function lock(User $actor, PayrollPeriod $period): PayrollPeriod
    {
        abort_unless($actor->hasPermissionScope('payroll-periods.lock', 'ALL'), 403);

        return DB::transaction(function () use ($actor, $period): PayrollPeriod {
            $locked = PayrollPeriod::whereKey($period->id)->lockForUpdate()->firstOrFail();
            abort_if($locked->status === 'LOCKED', 409, 'Kỳ công đã khóa.');
            abort_unless($locked->status === 'APPROVED', 409, 'Kỳ công chưa được xác nhận.');
            $check = $this->reconcile($locked);
            if ($check['blocking'] !== []) {
                throw ValidationException::withMessages(['period' => 'Kỳ công còn lỗi chặn, không thể khóa.']);
            }
            foreach ($locked->records()->with(['employee', 'calculation.items'])->get() as $record) {
                $record->update(['snapshot' => ['employee' => $record->employee?->only(['id', 'code', 'name', 'department_id', 'position_id']), 'record' => $record->only(['approved_seconds', 'calculated_seconds', 'hourly_amount', 'bonus_amount', 'allowance_amount', 'total_amount']), 'calculation' => $record->calculation?->snapshot, 'items' => $record->calculation?->items?->toArray(), 'captured_at' => now()->toIso8601String()]]);
            }
            $locked->update(['status' => 'LOCKED', 'locked_by' => $actor->id, 'locked_at' => now(), 'version' => $locked->version + 1]);
            $this->audit($actor, $locked, 'payroll.period_locked');

            return $locked->refresh();
        });
    }

    private function syncRecords(PayrollPeriod $period): void
    {
        $employees = AttendanceRecord::where('status', 'APPROVED')->where('starts_at', '<', $period->ends_at)->where('ends_at', '>', $period->starts_at)->select('employee_id')->distinct()->pluck('employee_id');
        foreach ($employees as $employeeId) {
            $calculation = PayrollCalculation::where('employee_id', $employeeId)->where('period_starts_at', '<=', $period->starts_at)->where('period_ends_at', '>=', $period->ends_at)->whereNotIn('status', ['STALE', 'FAILED', 'ERROR', 'SUPERSEDED'])->latest('id')->first();
            $seconds = AttendanceRecord::where('employee_id', $employeeId)->where('status', 'APPROVED')->where('starts_at', '<', $period->ends_at)->where('ends_at', '>', $period->starts_at)->get()->sum(fn ($record): int => $record->starts_at->max($period->starts_at)->diffInSeconds($record->ends_at->min($period->ends_at)));
            PayrollPeriodRecord::updateOrCreate(['payroll_period_id' => $period->id, 'employee_id' => $employeeId], ['payroll_calculation_id' => $calculation?->id, 'status' => $calculation?->status ?? 'PENDING', 'approved_seconds' => $seconds, 'calculated_seconds' => $calculation?->total_seconds ?? 0, 'hourly_amount' => $calculation?->hourly_amount, 'bonus_amount' => $calculation?->bonus_amount, 'allowance_amount' => $calculation?->allowance_amount, 'total_amount' => $calculation?->total_amount]);
        }
    }

    private function audit(User $actor, PayrollPeriod $period, string $action, ?array $changes = null): void
    {
        AuditLog::create(['user_id' => $actor->id, 'action' => $action, 'subject_type' => PayrollPeriod::class, 'subject_id' => $period->id, 'changes' => $changes, 'ip_address' => request()->ip()]);
    }
}
