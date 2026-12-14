<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockMovement extends Model
{
    protected $fillable = ['stock_document_item_id', 'warehouse_id', 'equipment_item_id', 'equipment_asset_id', 'quantity_change', 'occurred_at'];

    protected function casts(): array
    {
        return ['quantity_change' => 'decimal:3', 'occurred_at' => 'datetime'];
    }

    public function documentItem(): BelongsTo
    {
        return $this->belongsTo(StockDocumentItem::class, 'stock_document_item_id');
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class, 'warehouse_id');
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(EquipmentItem::class, 'equipment_item_id');
    }

    public function asset(): BelongsTo
    {
        return $this->belongsTo(EquipmentAsset::class, 'equipment_asset_id');
    }
}
