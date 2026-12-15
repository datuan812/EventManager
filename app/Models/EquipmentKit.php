<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class EquipmentKit extends Model
{
    use SoftDeletes;

    protected $fillable = ['code', 'name', 'description', 'image_path', 'status', 'created_by', 'updated_by'];

    public function components(): HasMany
    {
        return $this->hasMany(EquipmentKitComponent::class, 'equipment_kit_id')->orderBy('sort_order');
    }
}
