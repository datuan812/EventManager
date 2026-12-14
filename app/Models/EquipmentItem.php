<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class EquipmentItem extends Model
{
    use SoftDeletes;

    protected $fillable = ['equipment_category_id', 'code', 'name', 'tracking_type', 'unit', 'description'];

    public function category(): BelongsTo
    {
        return $this->belongsTo(EquipmentCategory::class, 'equipment_category_id');
    }

    public function assets(): HasMany
    {
        return $this->hasMany(EquipmentAsset::class, 'equipment_item_id');
    }

    public function balances(): HasMany
    {
        return $this->hasMany(StockBalance::class, 'equipment_item_id');
    }

    public function stockDocumentItems(): HasMany
    {
        return $this->hasMany(StockDocumentItem::class, 'equipment_item_id');
    }

    public function movements(): HasMany
    {
        return $this->hasMany(StockMovement::class, 'equipment_item_id');
    }

    public function requestItems(): HasMany
    {
        return $this->hasMany(EventEquipmentRequestItem::class, 'equipment_item_id');
    }

    public function handoverItems(): HasMany
    {
        return $this->hasMany(EquipmentHandoverItem::class, 'equipment_item_id');
    }

    public function inspectionItems(): HasMany
    {
        return $this->hasMany(EquipmentInspectionItem::class, 'equipment_item_id');
    }

    public function incidents(): HasMany
    {
        return $this->hasMany(EquipmentIncident::class, 'equipment_item_id');
    }

    public function rentalItems(): HasMany
    {
        return $this->hasMany(EquipmentRentalItem::class, 'equipment_item_id');
    }
}
