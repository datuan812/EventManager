<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WorkType extends Model
{
    protected $fillable = ['code', 'name', 'description', 'sort_order', 'requires_event', 'status'];

    protected function casts(): array
    {
        return ['requires_event' => 'boolean'];
    }
}
