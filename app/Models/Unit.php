<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Unit extends Model
{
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
