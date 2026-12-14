<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EquipmentAssetStatusHistory extends Model
{
    protected $table = 'equipment_asset_status_history';

    public const UPDATED_AT = null;

    protected $fillable = ['equipment_asset_id', 'changed_by', 'status', 'condition', 'notes'];

    public function asset(): BelongsTo
    {
        return $this->belongsTo(EquipmentAsset::class, 'equipment_asset_id');
    }

    public function changedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
