<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Employee extends Model
{
    use SoftDeletes;

    protected $fillable = ['code', 'user_id', 'department_id', 'position_id', 'manager_id', 'name', 'employee_type', 'status', 'phone', 'email', 'avatar_path', 'gender', 'date_of_birth', 'address', 'notes', 'started_at', 'ended_at'];

    protected function casts(): array
    {
        return ['date_of_birth' => 'date', 'started_at' => 'date', 'ended_at' => 'date'];
    }

    public function manager(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'manager_id');
    }

    public function directReports(): HasMany
    {
        return $this->hasMany(Employee::class, 'manager_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class, 'department_id');
    }

    public function position(): BelongsTo
    {
        return $this->belongsTo(Position::class, 'position_id');
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(EventTask::class, 'employee_id');
    }

    public function attendanceRecords(): HasMany
    {
        return $this->hasMany(AttendanceRecord::class, 'employee_id');
    }

    public function payRates(): HasMany
    {
        return $this->hasMany(EmployeePayRate::class);
    }

    public function payrollCalculations(): HasMany
    {
        return $this->hasMany(PayrollCalculation::class);
    }

    public function equipmentHandovers(): HasMany
    {
        return $this->hasMany(EquipmentHandover::class, 'received_by');
    }

    public function managedEvents(): BelongsToMany
    {
        return $this->belongsToMany(Event::class, 'event_managers')->withTimestamps();
    }

    public function assignedEvents(): BelongsToMany
    {
        return $this->belongsToMany(Event::class, 'event_assignments')->withTimestamps();
    }
}
