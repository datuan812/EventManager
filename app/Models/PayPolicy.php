<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PayPolicy extends Model
{
    protected $fillable = ['code', 'name', 'description', 'scope_type', 'scope_id', 'priority', 'status', 'created_by'];

    public function versions(): HasMany
    {
        return $this->hasMany(PayPolicyVersion::class);
    }
}
