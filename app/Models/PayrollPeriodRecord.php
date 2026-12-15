<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PayrollPeriodRecord extends Model
{
    protected $fillable = ['payroll_period_id', 'employee_id', 'payroll_calculation_id', 'status', 'approved_seconds', 'calculated_seconds', 'hourly_amount', 'bonus_amount', 'allowance_amount', 'total_amount', 'payment_status', 'snapshot'];

    protected function casts(): array
    {
        return ['hourly_amount' => 'decimal:2', 'bonus_amount' => 'decimal:2', 'allowance_amount' => 'decimal:2', 'total_amount' => 'decimal:2', 'snapshot' => 'array'];
    }

    public function period(): BelongsTo
    {
        return $this->belongsTo(PayrollPeriod::class, 'payroll_period_id');
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function calculation(): BelongsTo
    {
        return $this->belongsTo(PayrollCalculation::class, 'payroll_calculation_id');
    }
}
