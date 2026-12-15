<?php

namespace App\Services;

use App\Models\AttendanceRecord;
use App\Models\Employee;
use App\Models\PayrollCalculation;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class TimesheetQueryService
{
    public function employeeForUser(int $userId): Employee
    {
        return Employee::where('user_id', $userId)->firstOrFail();
    }

    /** @return array<string, mixed> */
    public function timesheet(Employee $employee, CarbonImmutable $from, CarbonImmutable $to): array
    {
        $records = $this->records($employee, $from, $to)->get();
        $approved = $records->where('status', 'APPROVED');
        $open = $records->whereNull('ends_at');
        $seconds = static fn ($record): int => $record->ends_at ? max(0, $record->starts_at->diffInSeconds($record->ends_at)) : 0;

        return [
            'employee' => $employee->only(['id', 'code', 'name']),
            'period' => ['from' => $from->toIso8601String(), 'to' => $to->toIso8601String()],
            'summary' => [
                'recorded_seconds' => $records->sum($seconds),
                'approved_seconds' => $approved->sum($seconds),
                'pending_seconds' => $records->whereIn('status', ['MANAGER_CONFIRMED', 'PENDING_HR'])->sum($seconds),
                'supplement_seconds' => $records->whereIn('status', ['NEEDS_INFO', 'RETURNED'])->sum($seconds),
                'rejected_count' => $records->where('status', 'REJECTED')->count(),
                'open_count' => $open->count(),
                'working_days' => $approved->filter(fn ($record) => $record->starts_at)->map(fn ($record) => $record->starts_at->setTimezone(config('app.timezone'))->toDateString())->unique()->count(),
            ],
            'records' => $records->map(fn ($record) => [
                'id' => $record->id,
                'starts_at' => $record->starts_at?->toIso8601String(),
                'ends_at' => $record->ends_at?->toIso8601String(),
                'duration_seconds' => $seconds($record),
                'status' => $record->status,
                'event' => $record->event?->only(['id', 'name']),
                'work_type' => $record->workType?->only(['id', 'name']),
                'schedule' => $record->eventSchedule?->only(['id', 'name']),
                'warnings' => $record->warnings,
            ])->values(),
        ];
    }

    /** @return array<string, mixed> */
    public function earnings(Employee $employee, CarbonImmutable $from, CarbonImmutable $to): array
    {
        $calculation = $this->canonicalCalculation($employee, $from, $to);
        $timesheet = $this->timesheet($employee, $from, $to);

        if (! $calculation) {
            return [...$timesheet, 'calculation' => null, 'earnings' => null, 'status' => 'UNCALCULATED'];
        }

        $calculation->load('items.attendanceRecord.event', 'items.attendanceRecord.workType');
        $known = $calculation->getAttribute('total_amount');

        return [...$timesheet, 'calculation' => [
            'id' => $calculation->id,
            'run_id' => $calculation->run_id,
            'status' => $calculation->status,
            'period_starts_at' => $calculation->period_starts_at->toIso8601String(),
            'period_ends_at' => $calculation->period_ends_at->toIso8601String(),
            'created_at' => $calculation->created_at?->toIso8601String(),
            'warnings' => $calculation->warnings,
            'errors' => $calculation->errors,
        ], 'earnings' => [
            'total_seconds' => $calculation->total_seconds,
            'hourly_amount' => $calculation->hourly_amount,
            'bonus_amount' => $calculation->bonus_amount,
            'allowance_amount' => $calculation->allowance_amount,
            'total_amount' => $known,
            'items' => $calculation->items->map(fn ($item) => [
                'id' => $item->id, 'attendance_record_id' => $item->attendance_record_id,
                'starts_at' => $item->starts_at->toIso8601String(), 'ends_at' => $item->ends_at->toIso8601String(),
                'duration_seconds' => $item->duration_seconds, 'base_rate' => $item->base_rate,
                'rate_method' => $item->rate_method, 'multiplier' => $item->multiplier,
                'effective_rate' => $item->effective_rate, 'amount' => $item->amount,
                'snapshot' => $item->snapshot,
            ])->values(),
        ], 'status' => $calculation->status === 'PROVISIONAL' ? 'PROVISIONAL' : $calculation->status];
    }

    public function canonicalCalculation(Employee $employee, CarbonImmutable $from, CarbonImmutable $to): ?PayrollCalculation
    {
        return PayrollCalculation::where('employee_id', $employee->id)
            ->where('period_starts_at', '<=', $from)
            ->where('period_ends_at', '>=', $to)
            ->whereNotIn('status', ['STALE', 'SUPERSEDED', 'FAILED', 'ERROR'])
            ->latest('id')->first();
    }

    public function records(Employee $employee, CarbonImmutable $from, CarbonImmutable $to): Builder
    {
        return AttendanceRecord::with(['event:id,name', 'workType:id,name', 'eventSchedule:id,name'])
            ->where('employee_id', $employee->id)
            ->where('starts_at', '<', $to)->where(function (Builder $query) use ($from): void {
                $query->whereNull('ends_at')->orWhere('ends_at', '>', $from);
            })->orderBy('starts_at');
    }

    public function management(Employee $employee, CarbonImmutable $from, CarbonImmutable $to, int $perPage = 20): LengthAwarePaginator
    {
        return Employee::query()->with(['department:id,name', 'position:id,name'])->whereKey($employee->id)->paginate($perPage);
    }
}
