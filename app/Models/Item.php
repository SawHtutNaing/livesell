<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Item extends Model
{
    protected $fillable = [
    'name',
    'code',
    'input_date',
    'quantity',
    'unit_id',
    'each_price',
    'total_cost_price',
    'sell_price',
    'left_stock',
    'image',
];
protected $casts = [
    'input_date' => 'date'
];

public function unit(){
    return $this->belongsTo(Unit::class);
}

}
