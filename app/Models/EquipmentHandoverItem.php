<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EquipmentHandoverItem extends Model
{
    protected $fillable = ['equipment_handover_id', 'equipment_item_id', 'equipment_asset_id', 'quantity'];

    protected function casts(): array
    {
        return ['quantity' => 'decimal:3'];
    }

    public function handover(): BelongsTo
    {
        return $this->belongsTo(EquipmentHandover::class, 'equipment_handover_id');
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(EquipmentItem::class, 'equipment_item_id');
    }

    public function asset(): BelongsTo
    {
        return $this->belongsTo(EquipmentAsset::class, 'equipment_asset_id');
    }

    public function returns(): HasMany
    {
        return $this->hasMany(EquipmentReturnItem::class, 'equipment_handover_item_id');
    }
}
