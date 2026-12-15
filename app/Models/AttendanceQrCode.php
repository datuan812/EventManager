<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AttendanceQrCode extends Model
{
    protected $fillable = ['event_id', 'event_location_id', 'token_hash', 'expires_at', 'revoked_at', 'created_by'];

    protected $hidden = ['token_hash'];

    protected function casts(): array
    {
        return ['expires_at' => 'datetime', 'revoked_at' => 'datetime'];
    }
}
