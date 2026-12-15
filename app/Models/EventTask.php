<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EventTask extends Model
{
    protected $fillable = ['event_id', 'employee_id', 'event_schedule_id', 'department_id', 'assigned_by', 'code', 'name', 'status', 'priority', 'starts_at', 'due_at', 'completed_at', 'description', 'notes'];

    protected function casts(): array
    {
        return ['starts_at' => 'datetime', 'due_at' => 'datetime', 'completed_at' => 'datetime'];
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class, 'event_id');
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'employee_id');
    }

    public function schedule(): BelongsTo
    {
        return $this->belongsTo(EventSchedule::class, 'event_schedule_id');
    }

    public function statusHistory(): HasMany
    {
        return $this->hasMany(EventTaskStatusHistory::class, 'event_task_id');
    }
}
