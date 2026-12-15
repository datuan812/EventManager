<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PayPolicyTimeBand extends Model
{
    protected $fillable = ['pay_policy_version_id', 'name', 'starts_at', 'ends_at', 'rate_method', 'fixed_rate', 'multiplier', 'day_type', 'sort_order', 'notes'];

    protected function casts(): array
    {
        return ['fixed_rate' => 'decimal:2', 'multiplier' => 'decimal:4'];
    }

    public function version(): BelongsTo
    {
        return $this->belongsTo(PayPolicyVersion::class, 'pay_policy_version_id');
    }
}
