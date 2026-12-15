<?php

namespace App\Services;

use App\Models\AttendanceRecord;
use App\Models\AuditLog;
use App\Models\Employee;
use App\Models\EmployeePayRate;
use App\Models\PayPolicyTimeBand;
use App\Models\PayPolicyVersion;
use App\Models\PayrollCalculation;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PayrollCalculationService
{
    private const TIMEZONE = 'Asia/Ho_Chi_Minh';

    public function calculate(User $actor, int $employeeId, string $startsAt, string $endsAt, ?int $recalculateFrom = null): PayrollCalculation
    {
        abort_unless($actor->hasPermissionScope('payroll-calculations.calculate', 'ALL'), 403);
        $employee = Employee::with(['department:id,name', 'position:id,name'])->findOrFail($employeeId);
        $periodStart = CarbonImmutable::parse($startsAt)->utc();
        $periodEnd = CarbonImmutable::parse($endsAt)->utc();
        if ($periodEnd <= $periodStart) {
            throw ValidationException::withMessages(['period' => 'Khoảng tính tiền không hợp lệ.']);
        }

        return DB::transaction(function () use ($actor, $employee, $periodStart, $periodEnd, $recalculateFrom): PayrollCalculation {
            $old = $recalculateFrom ? PayrollCalculation::whereKey($recalculateFrom)->lockForUpdate()->first() : null;
            if ($old) {
                $old->update(['status' => 'STALE']);
            }
            $records = AttendanceRecord::where('employee_id', $employee->id)->where('status', 'APPROVED')->whereNotNull('ends_at')->where('starts_at', '<', $periodEnd)->where('ends_at', '>', $periodStart)->orderBy('starts_at')->lockForUpdate()->get();
            $validationErrors = $this->validateAttendance($records);
            $result = PayrollCalculation::create(['run_id' => (string) Str::uuid(), 'employee_id' => $employee->id, 'period_starts_at' => $periodStart, 'period_ends_at' => $periodEnd, 'status' => $validationErrors ? 'ERROR' : 'PROVISIONAL', 'errors' => $validationErrors ?: null, 'warnings' => [], 'snapshot' => ['engine' => 'TASK_07.4', 'timezone' => self::TIMEZONE, 'attendance_status' => 'APPROVED_ONLY', 'created_at' => now()->toIso8601String()], 'created_by' => $actor->id, 'recalculated_from' => $old?->id]);
            if ($validationErrors) {
                $this->audit($actor, $result, 'payroll.calculation_failed', ['errors' => $validationErrors]);

                return $result;
            }
            $warnings = [];
            $hourlyAmount = '0.00';
            $totalSeconds = 0;
            foreach ($records as $record) {
                try {
                    foreach ($this->segments($employee, $record, $periodStart, $periodEnd) as $segment) {
                        $amount = $this->money(bcmul((string) $segment['seconds'], bcdiv($segment['effective_rate'], '3600', 8), 8));
                        $segment['amount'] = $amount;
                        $hourlyAmount = bcadd($hourlyAmount, $amount, 8);
                        $totalSeconds += $segment['seconds'];
                        $result->items()->create($segment['item'] + ['amount' => $amount]);
                        $warnings = array_merge($warnings, $segment['warnings']);
                    }
                } catch (ValidationException $exception) {
                    $warnings[] = ['record_id' => $record->id, 'message' => $exception->getMessage()];
                }
            }
            if ($totalSeconds === 0 && ! $warnings) {
                $warnings[] = ['message' => 'Không có khoảng giờ APPROVED trong phạm vi tính.'];
            }
            $warnings[] = ['code' => 'BONUS_ALLOWANCE_UNRESOLVED', 'message' => 'Bonus và phụ cấp chưa được áp dụng tự động nếu chưa có quy tắc được xác nhận.'];
            $warnings[] = ['code' => 'OT_REVIEW_REQUIRED', 'message' => 'OT/làm đêm cần chính sách được xác nhận riêng.'];
            $result->update(['total_seconds' => $totalSeconds, 'hourly_amount' => $this->money($hourlyAmount), 'bonus_amount' => null, 'allowance_amount' => null, 'total_amount' => $this->money($hourlyAmount), 'warnings' => $warnings]);
            $this->audit($actor, $result, 'payroll.calculated', ['employee_id' => $employee->id, 'period' => [$periodStart, $periodEnd], 'status' => $result->status]);

            return $result->fresh('items');
        }, 3);
    }

    public function batch(User $actor, array $employeeIds, string $startsAt, string $endsAt): array
    {
        abort_unless($actor->hasPermissionScope('payroll-calculations.calculate', 'ALL'), 403);
        $results = [];
        foreach (array_values(array_unique($employeeIds)) as $employeeId) {
            try {
                $results[] = ['employee_id' => $employeeId, 'result' => $this->calculate($actor, (int) $employeeId, $startsAt, $endsAt)];
            } catch (\Throwable $exception) {
                $results[] = ['employee_id' => $employeeId, 'error' => $exception->getMessage()];
            }
        }

        return $results;
    }

    private function segments(Employee $employee, AttendanceRecord $record, CarbonImmutable $periodStart, CarbonImmutable $periodEnd): array
    {
        $start = CarbonImmutable::parse($record->starts_at)->utc()->max($periodStart);
        $end = CarbonImmutable::parse($record->ends_at)->utc()->min($periodEnd);
        $segments = [];
        $cursor = $start;
        while ($cursor < $end) {
            $local = $cursor->setTimezone(self::TIMEZONE);
            $rate = $this->rateAt($employee->id, $local);
            $policy = $this->policyAt($employee, $local);
            $band = $policy ? $this->bandAt($policy->timeBands, $local) : null;
            if (! $rate) {
                throw ValidationException::withMessages(['rate' => 'Thiếu đơn giá tại '.$local->toDateTimeString().'.']);
            }
            if (! $policy || ! $band) {
                throw ValidationException::withMessages(['policy' => 'Thiếu chính sách/khung giờ tại '.$local->toDateTimeString().'.']);
            }
            $next = $end;
            $next = $this->nextBoundary($next, $local, $policy->timeBands, $rate, $employee->id);
            $seconds = $cursor->diffInSeconds($next);
            $effectiveRate = $band->rate_method === 'FIXED_RATE' ? (string) $band->fixed_rate : bcmul((string) $rate->hourly_rate, (string) $band->multiplier, 8);
            $warnings = [];
            if ($band->day_type !== 'WORKING_DAY') {
                $warnings[] = ['code' => 'DAY_TYPE_REVIEW', 'message' => 'Loại ngày '.$band->day_type.' cần đối chiếu chính sách ngày.'];
            }
            $segments[] = ['item' => ['attendance_record_id' => $record->id, 'starts_at' => $cursor, 'ends_at' => $next, 'duration_seconds' => $seconds, 'base_rate' => $rate->hourly_rate, 'rate_method' => $band->rate_method, 'multiplier' => $band->multiplier, 'effective_rate' => $this->money($effectiveRate), 'pay_policy_id' => $policy->policy_id, 'pay_policy_version_id' => $policy->id, 'employee_pay_rate_id' => $rate->id, 'snapshot' => ['attendance_record_id' => $record->id, 'status' => $record->status, 'rate_id' => $rate->id, 'policy_version_id' => $policy->id, 'band_id' => $band->id, 'timezone' => self::TIMEZONE]], 'seconds' => $seconds, 'effective_rate' => $this->money($effectiveRate), 'warnings' => $warnings];
            $cursor = $next;
        }

        return $segments;
    }

    private function nextBoundary(CarbonImmutable $fallback, CarbonImmutable $local, $bands, EmployeePayRate $rate, int $employeeId): CarbonImmutable
    {
        $candidates = [$fallback, $local->startOfDay()->addDay()->setTimezone('UTC')];
        foreach ($bands as $band) {
            foreach ([$band->starts_at, $band->ends_at] as $time) {
                $candidate = $local->startOfDay()->setTimeFromTimeString((string) $time);
                if ($candidate <= $local) {
                    $candidate = $candidate->addDay();
                }
                $candidates[] = $candidate->setTimezone('UTC');
            }
        }
        $rateEnd = $rate->effective_to?->endOfDay();
        if ($rateEnd && $rateEnd->greaterThan($local)) {
            $candidates[] = $rateEnd->setTimezone('UTC');
        }
        $nextRate = EmployeePayRate::where('employee_id', $employeeId)->whereDate('effective_from', '>', $local->toDateString())->orderBy('effective_from')->first();
        if ($nextRate) {
            $candidates[] = CarbonImmutable::parse($nextRate->effective_from, self::TIMEZONE)->startOfDay()->setTimezone('UTC');
        }
        $nextPolicy = PayPolicyVersion::whereDate('effective_from', '>', $local->toDateString())->orderBy('effective_from')->first();
        if ($nextPolicy) {
            $candidates[] = CarbonImmutable::parse($nextPolicy->effective_from, self::TIMEZONE)->startOfDay()->setTimezone('UTC');
        }

        return collect($candidates)->filter(fn ($value) => $value > $local->setTimezone('UTC'))->sort()->first() ?? $fallback;
    }

    private function rateAt(int $employeeId, CarbonImmutable $local): ?EmployeePayRate
    {
        return EmployeePayRate::where('employee_id', $employeeId)->where('status', 'ACTIVE')->whereDate('effective_from', '<=', $local->toDateString())->where(fn ($q) => $q->whereNull('effective_to')->orWhereDate('effective_to', '>=', $local->toDateString()))->orderByDesc('effective_from')->get()->when(fn ($items) => $items->count() > 1, fn () => throw ValidationException::withMessages(['rate' => 'Có nhiều đơn giá cùng hiệu lực.']))->first();
    }

    private function policyAt(Employee $employee, CarbonImmutable $local): ?PayPolicyVersion
    {
        $assignments = PayPolicyAssignment::with(['version.policy', 'version.timeBands'])
            ->where('status', 'ACTIVE')
            ->whereDate('effective_from', '<=', $local->toDateString())
            ->where(fn ($q) => $q->whereNull('effective_to')->orWhereDate('effective_to', '>=', $local->toDateString()))
            ->where(function ($q) use ($employee): void {
                $q->where('employee_id', $employee->id)->orWhere('department_id', $employee->department_id)->orWhere('position_id', $employee->position_id);
            })->get();
        if ($assignments->isNotEmpty()) {
            $assignment = $assignments->sortByDesc(fn (PayPolicyAssignment $item) => [$item->employee_id === $employee->id ? 3 : ($item->department_id === $employee->department_id || $item->position_id === $employee->position_id ? 2 : 1), $item->priority])->first();
            if ($assignment?->version?->status === 'ACTIVE' && $assignment->version->policy?->status === 'ACTIVE') {
                return $assignment->version;
            }
        }
        $versions = PayPolicyVersion::with(['policy', 'timeBands'])->where('status', 'ACTIVE')->whereDate('effective_from', '<=', $local->toDateString())->where(fn ($q) => $q->whereNull('effective_to')->orWhereDate('effective_to', '>=', $local->toDateString()))->whereHas('policy', fn ($q) => $q->where('status', 'ACTIVE'))->get();
        $matches = $versions->filter(function (PayPolicyVersion $version) use ($employee): bool {
            $policy = $version->policy;

            return $policy->scope_type === 'COMPANY' || ($policy->scope_type === 'EMPLOYEE' && (int) $policy->scope_id === (int) $employee->id) || ($policy->scope_type === 'DEPARTMENT' && (int) $policy->scope_id === (int) $employee->department_id) || ($policy->scope_type === 'POSITION' && (int) $policy->scope_id === (int) $employee->position_id);
        })->sortByDesc(fn (PayPolicyVersion $version) => [$version->policy->scope_type === 'EMPLOYEE' ? 4 : ($version->policy->scope_type === 'DEPARTMENT' || $version->policy->scope_type === 'POSITION' ? 3 : 1), $version->policy->priority, $version->version]);
        if ($matches->count() > 1 && $matches->first()->policy->priority === $matches->skip(1)->first()->policy->priority && $matches->first()->policy->scope_type === $matches->skip(1)->first()->policy->scope_type) {
            throw ValidationException::withMessages(['policy' => 'Nhiều chính sách cùng ưu tiên và phạm vi.']);
        }

        return $matches->first();
    }

    private function bandAt($bands, CarbonImmutable $local): ?PayPolicyTimeBand
    {
        $minute = ((int) $local->format('H') * 60) + (int) $local->format('i');

        return $bands->first(function (PayPolicyTimeBand $band) use ($minute): bool {
            $start = ((int) substr((string) $band->starts_at, 0, 2) * 60) + (int) substr((string) $band->starts_at, 3, 2);
            $end = ((int) substr((string) $band->ends_at, 0, 2) * 60) + (int) substr((string) $band->ends_at, 3, 2);

            return $start < $end ? $minute >= $start && $minute < $end : $minute >= $start || $minute < $end;
        });
    }

    private function validateAttendance($records): array
    {
        $errors = [];
        $previousEnd = null;
        foreach ($records as $record) {
            if (! $record->ends_at || $record->ends_at <= $record->starts_at) {
                $errors[] = ['record_id' => $record->id, 'message' => 'Khoảng thời gian không hợp lệ.'];
            } if ($previousEnd && $record->starts_at < $previousEnd) {
                $errors[] = ['record_id' => $record->id, 'message' => 'Khoảng thời gian APPROVED bị trùng.'];
            } $previousEnd = $record->ends_at;
        }

        return $errors;
    }

    private function money(string $value): string
    {
        return bcadd($value, '0', 2);
    }

    private function audit(User $actor, PayrollCalculation $result, string $action, array $changes): void
    {
        AuditLog::create(['user_id' => $actor->id, 'action' => $action, 'subject_type' => PayrollCalculation::class, 'subject_id' => $result->id, 'changes' => $changes, 'ip_address' => request()->ip()]);
    }
}
