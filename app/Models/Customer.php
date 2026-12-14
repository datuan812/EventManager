<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Customer extends Model
{
    use SoftDeletes;

    protected $fillable = ['name', 'notes', 'email', 'phone', 'contact_name', 'address'];

    public function events(): HasMany
    {
        return $this->hasMany(Event::class, 'customer_id');
    }
}
