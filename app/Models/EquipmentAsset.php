<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class EquipmentAsset extends Model
{
    use SoftDeletes;

    public function statusHistory(): HasMany
    {
        return $this->hasMany(EquipmentAssetStatusHistory::class);
    }

    protected $fillable = ['equipment_item_id', 'warehouse_id', 'serial_number', 'status', 'condition'];

    public function item(): BelongsTo
    {
        return $this->belongsTo(EquipmentItem::class, 'equipment_item_id');
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class, 'warehouse_id');
    }

    public function stockDocumentItems(): HasMany
    {
        return $this->hasMany(StockDocumentItem::class, 'equipment_asset_id');
    }

    public function movements(): HasMany
    {
        return $this->hasMany(StockMovement::class, 'equipment_asset_id');
    }

    public function handoverItems(): HasMany
    {
        return $this->hasMany(EquipmentHandoverItem::class, 'equipment_asset_id');
    }

    public function inspectionItems(): HasMany
    {
        return $this->hasMany(EquipmentInspectionItem::class, 'equipment_asset_id');
    }

    public function incidents(): HasMany
    {
        return $this->hasMany(EquipmentIncident::class, 'equipment_asset_id');
    }
}
