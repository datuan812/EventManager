<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class EquipmentItem extends Model
{
    use SoftDeletes;

    protected $fillable = ['equipment_category_id', 'unit_id', 'code', 'name', 'brand', 'model', 'tracking_type', 'usage_type', 'unit', 'short_description', 'detail_description', 'description', 'minimum_stock', 'turnover_minutes', 'status', 'image_path', 'created_by', 'updated_by'];

    protected function casts(): array
    {
        return ['minimum_stock' => 'decimal:3'];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(EquipmentCategory::class, 'equipment_category_id');
    }

    public function unitOfMeasure(): BelongsTo
    {
        return $this->belongsTo(EquipmentUnit::class, 'unit_id');
    }

    public function specifications(): HasMany
    {
        return $this->hasMany(EquipmentTypeSpecification::class, 'equipment_item_id')->orderBy('sort_order');
    }

    public function kits(): BelongsToMany
    {
        return $this->belongsToMany(EquipmentKit::class, 'equipment_kit_components', 'equipment_item_id', 'equipment_kit_id')->withPivot(['quantity', 'notes', 'sort_order']);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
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
