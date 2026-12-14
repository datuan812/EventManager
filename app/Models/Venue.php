<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Venue extends Model
{
    use SoftDeletes;

    protected $fillable = ['code', 'name', 'notes', 'address', 'contact_name', 'phone', 'capacity', 'status'];

    public function eventLocations(): HasMany
    {
        return $this->hasMany(EventLocation::class, 'venue_id');
    }
}
