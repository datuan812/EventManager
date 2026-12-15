<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PayrollCalculation extends Model
{
    protected $fillable = ['run_id', 'employee_id', 'period_starts_at', 'period_ends_at', 'status', 'total_seconds', 'hourly_amount', 'bonus_amount', 'allowance_amount', 'total_amount', 'snapshot', 'warnings', 'errors', 'created_by', 'recalculated_from'];

    protected function casts(): array
    {
        return ['period_starts_at' => 'datetime', 'period_ends_at' => 'datetime', 'hourly_amount' => 'decimal:2', 'bonus_amount' => 'decimal:2', 'allowance_amount' => 'decimal:2', 'total_amount' => 'decimal:2', 'snapshot' => 'array', 'warnings' => 'array', 'errors' => 'array'];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(PayrollCalculationItem::class);
    }
}
