<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Event extends Model
{
    use SoftDeletes;

    protected $fillable = ['code', 'type', 'customer_id', 'customer_contact_id', 'created_by', 'name', 'status', 'starts_at', 'ends_at', 'description', 'notes'];

    protected function casts(): array
    {
        return ['starts_at' => 'datetime', 'ends_at' => 'datetime'];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    public function customerContact(): BelongsTo
    {
        return $this->belongsTo(CustomerContact::class, 'customer_contact_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function locations(): HasMany
    {
        return $this->hasMany(EventLocation::class, 'event_id');
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(EventSchedule::class, 'event_id');
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(EventTask::class, 'event_id');
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(EventAssignment::class);
    }

    public function statusHistory(): HasMany
    {
        return $this->hasMany(EventStatusHistory::class, 'event_id');
    }

    public function attendanceRecords(): HasMany
    {
        return $this->hasMany(AttendanceRecord::class, 'event_id');
    }

    public function equipmentRequests(): HasMany
    {
        return $this->hasMany(EventEquipmentRequest::class, 'event_id');
    }

    public function handovers(): HasMany
    {
        return $this->hasMany(EquipmentHandover::class, 'event_id');
    }

    public function equipmentInspections(): HasMany
    {
        return $this->hasMany(EquipmentInspection::class, 'event_id');
    }

    public function equipmentIncidents(): HasMany
    {
        return $this->hasMany(EquipmentIncident::class, 'event_id');
    }

    public function rentals(): HasMany
    {
        return $this->hasMany(EquipmentRental::class, 'event_id');
    }

    public function managers(): BelongsToMany
    {
        return $this->belongsToMany(Employee::class, 'event_managers')->withTimestamps();
    }

    public function employees(): BelongsToMany
    {
        return $this->belongsToMany(Employee::class, 'event_assignments')->withTimestamps();
    }

    public function activeEmployees(): BelongsToMany
    {
        return $this->belongsToMany(Employee::class, 'event_assignments')
            ->wherePivot('status', 'ACTIVE')
            ->where(function ($query): void {
                $query->where('event_assignments.has_event_assignment', true)
                    ->orWhereExists(function ($query): void {
                        $query->selectRaw('1')->from('schedule_assignments')
                            ->join('event_schedules', 'event_schedules.id', '=', 'schedule_assignments.event_schedule_id')
                            ->whereColumn('schedule_assignments.event_assignment_id', 'event_assignments.id')
                            ->where('schedule_assignments.status', 'ACTIVE')
                            ->where('event_schedules.status', '!=', 'CANCELLED');
                    });
            });
    }
}
