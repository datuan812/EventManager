<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EventTaskStatusHistory extends Model
{
    protected $table = 'event_task_status_history';

    public const UPDATED_AT = null;

    protected $fillable = ['event_task_id', 'user_id', 'previous_status', 'status', 'notes'];

    public function task(): BelongsTo
    {
        return $this->belongsTo(EventTask::class, 'event_task_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
