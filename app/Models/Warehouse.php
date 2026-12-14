<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Warehouse extends Model
{
    use SoftDeletes;

    protected $fillable = ['code', 'name', 'address'];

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
