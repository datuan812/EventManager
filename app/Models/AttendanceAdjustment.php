<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AttendanceAdjustment extends Model
{
    protected $fillable = ['employee_id', 'attendance_record_id', 'work_type_id', 'event_id', 'event_schedule_id', 'type', 'starts_at', 'ends_at', 'location_name', 'reason', 'notes', 'status', 'has_overlap', 'manager_confirmed_by', 'manager_confirmed_at', 'manager_note', 'hr_approved_by', 'hr_approved_at', 'hr_note', 'correction_note', 'rejection_reason', 'original_snapshot', 'proposed_snapshot', 'applied_at'];

    protected function casts(): array
    {
        return ['starts_at' => 'datetime', 'ends_at' => 'datetime', 'manager_confirmed_at' => 'datetime', 'hr_approved_at' => 'datetime', 'applied_at' => 'datetime', 'has_overlap' => 'boolean', 'original_snapshot' => 'array', 'proposed_snapshot' => 'array'];
    }

    public function workType(): BelongsTo
    {
        return $this->belongsTo(WorkType::class);
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function eventSchedule(): BelongsTo
    {
        return $this->belongsTo(EventSchedule::class);
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function approvalHistory(): HasMany
    {
        return $this->hasMany(AttendanceApprovalHistory::class);
    }
}
