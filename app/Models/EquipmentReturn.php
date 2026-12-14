<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EquipmentReturn extends Model
{
    protected $fillable = ['equipment_handover_id', 'received_by', 'returned_at', 'notes'];

    protected function casts(): array
    {
        return ['returned_at' => 'datetime'];
    }

    public function handover(): BelongsTo
    {
        return $this->belongsTo(EquipmentHandover::class, 'equipment_handover_id');
    }

    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(EquipmentReturnItem::class, 'equipment_return_id');
    }
}
