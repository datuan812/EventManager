<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EquipmentRentalItem extends Model
{
    protected $fillable = ['equipment_rental_id', 'equipment_item_id', 'description', 'quantity', 'cost'];

    protected function casts(): array
    {
        return ['quantity' => 'decimal:3', 'cost' => 'decimal:2'];
    }

    public function rental(): BelongsTo
    {
        return $this->belongsTo(EquipmentRental::class, 'equipment_rental_id');
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(EquipmentItem::class, 'equipment_item_id');
    }
}
