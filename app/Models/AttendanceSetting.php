<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AttendanceSetting extends Model
{
    protected $fillable = ['event_id', 'method', 'latitude', 'longitude', 'radius_meters', 'max_accuracy_meters', 'long_duration_seconds'];
}
