<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class Unit extends Model
{
    use BelongsToTenant;

    protected $fillable = ['name', 'count'];

    public function itemPrices()
    {
        return $this->hasMany(ItemUnit::class);
    }

    public function items()
    {
        return $this->belongsToMany(Item::class, 'item_unit')
            ->withPivot('id', 'price')
            ->withTimestamps();
    }
}
