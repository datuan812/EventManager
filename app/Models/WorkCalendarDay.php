<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WorkCalendarDay extends Model
{
    protected $fillable = ['work_calendar_id', 'calendar_date', 'day_type', 'holiday_name', 'is_paid', 'notes'];

    protected function casts(): array
    {
        return ['calendar_date' => 'date', 'is_paid' => 'boolean'];
    }
}
