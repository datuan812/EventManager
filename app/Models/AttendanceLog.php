<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AttendanceLog extends Model
{
    protected $fillable = ['attendance_record_id', 'employee_id', 'action', 'recorded_at', 'verification_method', 'verification_result', 'latitude', 'longitude', 'accuracy_meters', 'distance_meters'];

    protected function casts(): array
    {
        return ['recorded_at' => 'datetime'];
    }
}
