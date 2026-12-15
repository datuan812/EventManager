<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EquipmentKitComponent extends Model
{
    protected $fillable = ['equipment_kit_id', 'equipment_item_id', 'quantity', 'notes', 'sort_order'];

    protected function casts(): array
    {
        return ['quantity' => 'decimal:3'];
    }

    public function kit(): BelongsTo
    {
        return $this->belongsTo(EquipmentKit::class, 'equipment_kit_id');
    }

    public function equipmentType(): BelongsTo
    {
        return $this->belongsTo(EquipmentItem::class, 'equipment_item_id');
    }
}
