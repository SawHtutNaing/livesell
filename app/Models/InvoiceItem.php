<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class InvoiceItem extends Model
{
    use BelongsToTenant;

   protected $fillable = [
    'invoice_id',
    'item_id',
    'item_variant_id',
    'quantity',
    'unit_id',
    'each_price',
    'unit_cost',
    'price_level',
];


public function item(){
        return $this->belongsTo(Item::class);
}



public function product(){
        return $this->belongsTo(Item::class);
}

public function invoice(){
    return $this->belongsTo(Invoice::class);
}

public function unit(){
    return $this->belongsTo(Unit::class);
}




    public function variant()
    {
        return $this->belongsTo(ItemVariant::class, 'item_variant_id');
    }
}
