<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AttendanceRecord extends Model
{
    protected $fillable = ['employee_id', 'event_id', 'work_type_id', 'event_schedule_id', 'event_assignment_id', 'event_task_id', 'event_location_id', 'location_name', 'starts_at', 'ends_at', 'notes', 'source', 'status', 'warnings', 'manager_confirmed_by', 'manager_confirmed_at', 'manager_note', 'hr_approved_by', 'hr_approved_at', 'hr_note', 'correction_note', 'rejection_reason', 'approval_version'];

    protected function casts(): array
    {
        return ['starts_at' => 'datetime', 'ends_at' => 'datetime', 'manager_confirmed_at' => 'datetime', 'hr_approved_at' => 'datetime', 'warnings' => 'array'];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'employee_id');
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class, 'event_id');
    }

    public function workType(): BelongsTo
    {
        return $this->belongsTo(WorkType::class);
    }

    public function eventSchedule(): BelongsTo
    {
        return $this->belongsTo(EventSchedule::class);
    }

    public function eventTask(): BelongsTo
    {
        return $this->belongsTo(EventTask::class);
    }

    public function eventLocation(): BelongsTo
    {
        return $this->belongsTo(EventLocation::class);
    }

    public function logs(): HasMany
    {
        return $this->hasMany(AttendanceLog::class);
    }

    public function approvalHistory(): HasMany
    {
        return $this->hasMany(AttendanceApprovalHistory::class);
    }
}
