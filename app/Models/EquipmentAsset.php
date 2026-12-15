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

    protected $fillable = ['equipment_item_id', 'warehouse_id', 'serial_number', 'status', 'condition', 'asset_code', 'manufacturer_serial', 'display_name', 'ownership_type', 'condition_status', 'lifecycle_status', 'purchased_at', 'purchase_price', 'asset_value', 'warranty_starts_at', 'warranty_ends_at', 'source_name', 'notes', 'image_path', 'qr_identifier', 'created_by', 'updated_by'];

    protected function casts(): array
    {
        return ['purchased_at' => 'date', 'warranty_starts_at' => 'date', 'warranty_ends_at' => 'date', 'purchase_price' => 'decimal:2', 'asset_value' => 'decimal:2'];
    }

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
