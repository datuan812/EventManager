<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OvertimePolicy extends Model
{
    protected $fillable = ['code', 'name', 'status', 'effective_from', 'effective_to', 'workday_multiplier', 'weekly_off_multiplier', 'holiday_multiplier', 'night_starts_at', 'night_ends_at', 'night_addition', 'night_overtime_addition', 'requires_confirmation', 'legal_basis', 'created_by'];

    protected function casts(): array
    {
        return ['workday_multiplier' => 'decimal:4', 'weekly_off_multiplier' => 'decimal:4', 'holiday_multiplier' => 'decimal:4', 'night_addition' => 'decimal:2', 'night_overtime_addition' => 'decimal:2', 'effective_from' => 'date', 'effective_to' => 'date', 'requires_confirmation' => 'boolean'];
    }
}
