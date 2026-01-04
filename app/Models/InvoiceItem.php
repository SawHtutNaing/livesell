<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InvoiceItem extends Model
{
   protected $fillable = [
    'invoice_id',
    'item_id',
    'quantity',
    'unit_id',
    'each_price',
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



}
