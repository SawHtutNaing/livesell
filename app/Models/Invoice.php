<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class Invoice extends Model
{
    use BelongsToTenant;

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
        'delivery_id',
        'delivery_cost',
        'shop_id',
        'order_status',
        'transition_id',
        'payment_type_id',
        'restocked',
        'township_id',
        'buyer_id',
        'points_earned',
        'points_used',
    ];

    protected $casts = [
        'received_date' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'restocked' => 'boolean',
    ];

    public function buyer()
    {
        return $this->belongsTo(Buyer::class);
    }

    public function pointLogs()
    {
        return $this->hasMany(BuyerPointLog::class);
    }

    public function delivery()
    {
        return $this->belongsTo(Delivery::class);
    }

    public function refunds()
    {
        return $this->hasMany(Invoice::class, 'original_invoice_id')->where('invoice_type', 'return');
    }

    public function isRefund(): bool
    {
        return $this->invoice_type === 'return';
    }

    public function paymentType()
    {
        return $this->belongsTo(PaymentType::class);
    }

    public function shop()
    {
        return $this->belongsTo(Shop::class);
    }

    public function township()
    {
        return $this->belongsTo(Township::class);
    }


public function seller(){
    return $this->belongsTo(User::class, 'seller_id' , 'id');
}

public function items(){
    return $this->hasMany(InvoiceItem::class);

}

public function originalInvoice(){
    return $this->belongsTo(Invoice::class, 'original_invoice_id' , 'id');


}
}
