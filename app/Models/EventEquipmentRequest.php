<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EventEquipmentRequest extends Model
{
    protected $fillable = ['event_id', 'requested_by', 'status', 'notes'];

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class, 'event_id');
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(EventEquipmentRequestItem::class, 'event_equipment_request_id');
    }

    public function handovers(): HasMany
    {
        return $this->hasMany(EquipmentHandover::class, 'event_equipment_request_id');
    }
}
