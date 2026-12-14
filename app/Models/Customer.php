<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Customer extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $fillable = ['code', 'name', 'type', 'company_name', 'tax_number', 'website', 'status', 'notes', 'email', 'phone', 'contact_name', 'address'];

    public function contacts(): HasMany
    {
        return $this->hasMany(CustomerContact::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(Event::class, 'customer_id');
    }
}
