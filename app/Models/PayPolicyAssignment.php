<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PayPolicyAssignment extends Model
{
    protected $fillable = ['pay_policy_version_id', 'employee_id', 'department_id', 'position_id', 'priority', 'effective_from', 'effective_to', 'status', 'created_by'];

    protected function casts(): array
    {
        return ['effective_from' => 'date', 'effective_to' => 'date'];
    }

    public function version(): BelongsTo
    {
        return $this->belongsTo(PayPolicyVersion::class, 'pay_policy_version_id');
    }
}
