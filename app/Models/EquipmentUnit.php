<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class EquipmentUnit extends Model
{
    use SoftDeletes;

    protected $fillable = ['code', 'name', 'symbol', 'description', 'allows_decimal', 'quantity_precision', 'status'];

    protected function casts(): array
    {
        return ['allows_decimal' => 'boolean'];
    }

    public function equipmentTypes(): HasMany
    {
        return $this->hasMany(EquipmentItem::class, 'unit_id');
    }
}
