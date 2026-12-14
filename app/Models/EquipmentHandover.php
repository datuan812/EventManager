<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EquipmentHandover extends Model
{
    protected $fillable = ['event_id', 'event_equipment_request_id', 'handed_over_by', 'received_by', 'handed_over_at', 'status', 'notes'];

    protected function casts(): array
    {
        return ['handed_over_at' => 'datetime'];
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class, 'event_id');
    }

    public function request(): BelongsTo
    {
        return $this->belongsTo(EventEquipmentRequest::class, 'event_equipment_request_id');
    }

    public function handedOverBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handed_over_by');
    }

    public function recipient(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'received_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(EquipmentHandoverItem::class, 'equipment_handover_id');
    }

    public function returns(): HasMany
    {
        return $this->hasMany(EquipmentReturn::class, 'equipment_handover_id');
    }
}
