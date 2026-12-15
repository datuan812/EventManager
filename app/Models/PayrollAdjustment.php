<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PayrollAdjustment extends Model
{
    protected $fillable = ['payroll_period_id', 'employee_id', 'source_attendance_record_id', 'requested_by', 'approved_by', 'status', 'amount', 'reason', 'before_snapshot', 'proposed_snapshot', 'approval_note', 'approved_at'];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'before_snapshot' => 'array', 'proposed_snapshot' => 'array', 'approved_at' => 'datetime'];
    }

    public function period(): BelongsTo
    {
        return $this->belongsTo(PayrollPeriod::class, 'payroll_period_id');
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }
}
