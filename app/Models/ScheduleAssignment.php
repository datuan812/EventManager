<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ScheduleAssignment extends Model
{
    protected $fillable = ['event_id', 'event_assignment_id', 'event_schedule_id', 'assigned_by', 'role_name', 'status', 'starts_at', 'ends_at', 'notes'];

    protected function casts(): array
    {
        return ['starts_at' => 'datetime', 'ends_at' => 'datetime'];
    }

    public function assignment(): BelongsTo
    {
        return $this->belongsTo(EventAssignment::class, 'event_assignment_id');
    }

    public function schedule(): BelongsTo
    {
        return $this->belongsTo(EventSchedule::class, 'event_schedule_id');
    }
}
