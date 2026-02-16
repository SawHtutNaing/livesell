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
    'owner_id',
];
protected $casts = [
    'input_date' => 'date'
];

public function unit(){
    return $this->belongsTo(Unit::class);
}

public function owner(){
    return $this->belongsTo(Owner::class);
}

public function invoiceItems(){
    return $this->hasMany(InvoiceItem::class);
}

// Accessor to get total sold quantity in base units
public function getTotalSoldQuantityInBaseUnitsAttribute()
{
    return $this->invoiceItems->sum('quantity') * ($this->unit ? $this->unit->count : 1);
}

}
