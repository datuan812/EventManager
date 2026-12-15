<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EquipmentTypeSpecification extends Model
{
    protected $fillable = ['equipment_item_id', 'name', 'value', 'unit', 'sort_order'];

    public function equipmentType(): BelongsTo
    {
        return $this->belongsTo(EquipmentItem::class, 'equipment_item_id');
    }
}
