<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmployeePayRate extends Model
{
    protected $fillable = ['employee_id', 'hourly_rate', 'currency', 'effective_from', 'effective_to', 'status', 'reason', 'notes', 'created_by', 'updated_by'];

    protected function casts(): array
    {
        return ['hourly_rate' => 'decimal:2', 'effective_from' => 'date', 'effective_to' => 'date'];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }
}
