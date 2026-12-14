<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EquipmentRental extends Model
{
    protected $fillable = ['supplier_id', 'event_id', 'number', 'status', 'starts_at', 'due_at', 'returned_at', 'total_cost', 'notes'];

    protected function casts(): array
    {
        return ['starts_at' => 'datetime', 'due_at' => 'datetime', 'returned_at' => 'datetime', 'total_cost' => 'decimal:2'];
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class, 'supplier_id');
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class, 'event_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(EquipmentRentalItem::class, 'equipment_rental_id');
    }
}
