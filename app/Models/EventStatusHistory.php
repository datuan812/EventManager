<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EventStatusHistory extends Model
{
    protected $table = 'event_status_history';

    protected $fillable = ['event_id', 'user_id', 'previous_status', 'status', 'notes'];

    public const UPDATED_AT = null;

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class, 'event_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
