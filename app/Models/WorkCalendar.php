<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WorkCalendar extends Model
{
    protected $fillable = ['code', 'name', 'year', 'status', 'notes', 'created_by'];

    public function days(): HasMany
    {
        return $this->hasMany(WorkCalendarDay::class);
    }
}
