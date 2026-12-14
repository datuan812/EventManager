<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EquipmentReturnItem extends Model
{
    protected $fillable = ['equipment_return_id', 'equipment_handover_item_id', 'quantity', 'condition'];

    protected function casts(): array
    {
        return ['quantity' => 'decimal:3'];
    }

    public function return(): BelongsTo
    {
        return $this->belongsTo(EquipmentReturn::class, 'equipment_return_id');
    }

    public function handoverItem(): BelongsTo
    {
        return $this->belongsTo(EquipmentHandoverItem::class, 'equipment_handover_item_id');
    }
}
