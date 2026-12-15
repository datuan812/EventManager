<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PayrollCalculationItem extends Model
{
    protected $fillable = ['payroll_calculation_id', 'attendance_record_id', 'starts_at', 'ends_at', 'duration_seconds', 'base_rate', 'rate_method', 'multiplier', 'effective_rate', 'amount', 'pay_policy_id', 'pay_policy_version_id', 'employee_pay_rate_id', 'snapshot'];

    protected function casts(): array
    {
        return ['starts_at' => 'datetime', 'ends_at' => 'datetime', 'base_rate' => 'decimal:2', 'multiplier' => 'decimal:4', 'effective_rate' => 'decimal:2', 'amount' => 'decimal:2', 'snapshot' => 'array'];
    }

    public function calculation(): BelongsTo
    {
        return $this->belongsTo(PayrollCalculation::class);
    }

    public function attendanceRecord(): BelongsTo
    {
        return $this->belongsTo(AttendanceRecord::class);
    }
}
