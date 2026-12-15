<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PayPolicyVersion extends Model
{
    protected $fillable = ['pay_policy_id', 'version', 'status', 'effective_from', 'effective_to', 'notes', 'confirmed_by', 'confirmed_at'];

    protected function casts(): array
    {
        return ['effective_from' => 'date', 'effective_to' => 'date', 'confirmed_at' => 'datetime'];
    }

    public function policy(): BelongsTo
    {
        return $this->belongsTo(PayPolicy::class, 'pay_policy_id');
    }

    public function timeBands(): HasMany
    {
        return $this->hasMany(PayPolicyTimeBand::class);
    }
}
