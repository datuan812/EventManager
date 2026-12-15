<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Warehouse extends Model
{
    use SoftDeletes;

    protected $fillable = ['code', 'name', 'address', 'contact_name', 'contact_phone', 'contact_email', 'description', 'notes', 'status', 'created_by', 'updated_by'];

    public function locations(): HasMany
    {
        return $this->hasMany(WarehouseLocation::class);
    }

    public function staffAssignments(): HasMany
    {
        return $this->hasMany(WarehouseStaffAssignment::class);
    }

    public function responsibleStaff(): HasMany
    {
        return $this->hasMany(WarehouseStaffAssignment::class)->where('status', 'ACTIVE')->where('responsibility', 'MANAGER');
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
        return $this->hasMany(EquipmentAsset::class, 'warehouse_id');
    }

    public function balances(): HasMany
    {
        return $this->hasMany(StockBalance::class, 'warehouse_id');
    }

    public function outgoingDocuments(): HasMany
    {
        return $this->hasMany(StockDocument::class, 'source_warehouse_id');
    }

    public function incomingDocuments(): HasMany
    {
        return $this->hasMany(StockDocument::class, 'destination_warehouse_id');
    }

    public function movements(): HasMany
    {
        return $this->hasMany(StockMovement::class, 'warehouse_id');
    }
}
