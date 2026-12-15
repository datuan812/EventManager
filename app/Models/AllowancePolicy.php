<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AllowancePolicy extends Model
{
    protected $fillable = ['code', 'name', 'status', 'calculation_type', 'amount', 'rate', 'rules', 'effective_from', 'effective_to', 'notes', 'created_by'];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'rate' => 'decimal:4', 'rules' => 'array', 'effective_from' => 'date', 'effective_to' => 'date'];
    }
}
