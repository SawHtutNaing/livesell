<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Invoice extends Model
{
    protected $fillable = [
    'invoice_number',
    'invoice_type',
    'buyer_name',
    'buyer_phone',
    'buyer_address',
    'seller_id',
    'original_invoice_id',
    'received_date',
    'remark',
    'lost_amount',
    'receiver_id',
    'total_price',
    'discount',
    'net_total',
];

}
