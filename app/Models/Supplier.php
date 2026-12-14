<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Supplier extends Model
{
    use SoftDeletes;

    protected $fillable = ['name', 'email', 'phone', 'address'];

    public function rentals(): HasMany
    {
        return $this->hasMany(EquipmentRental::class, 'supplier_id');
    }
}
