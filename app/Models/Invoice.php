<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class Invoice extends Model
{
    use BelongsToTenant;

    public function generateSaleNumber(): string
    {
        return 'AUM'.str_pad((string) $this->getKey(), 6, '0', STR_PAD_LEFT);
    }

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
        'paid_amount',
        'due_date',
    ];

    protected $casts = [
        'received_date' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'restocked' => 'boolean',
        'due_date' => 'date',
    ];

    /**
     * SQL for what is still owed on a sell invoice: total, less what was paid, less refunds.
     * (A refund of an unpaid credit sale lowers what the customer owes.)
     */
    public const BALANCE_SQL = "(invoices.net_total - invoices.paid_amount - COALESCE((SELECT SUM(r.net_total) FROM invoices r WHERE r.original_invoice_id = invoices.id AND r.invoice_type = 'return'), 0))";

    /**
     * Sell invoices the customer still owes money on.
     */
    public function scopeOutstanding($query)
    {
        return $query->where('invoices.invoice_type', 'sell')
            ->whereRaw(self::BALANCE_SQL . ' > 0.009');
    }

    /**
     * Adds a `balance` column (what is still owed) to the query.
     */
    public function scopeWithBalance($query)
    {
        if (empty($query->getQuery()->columns)) {
            $query->select('invoices.*');
        }

        return $query->selectRaw(self::BALANCE_SQL . ' as balance');
    }

    /**
     * What the customer still owes on this invoice.
     */
    public function balance(): float
    {
        if ($this->invoice_type !== 'sell') {
            return 0;
        }

        $refunded = array_key_exists('refunds_sum_net_total', $this->attributes)
            ? (float) $this->refunds_sum_net_total
            : (float) $this->refunds()->sum('net_total');

        return max(0, round((float) $this->net_total - (float) $this->paid_amount - $refunded, 2));
    }

    public function paymentSummary(): string
    {
        $payments = $this->payments->filter(fn ($payment) => (float) $payment->amount != 0);

        if ($payments->isEmpty()) {
            return $this->paymentType?->name ?? __('Not specified');
        }

        return $payments->map(fn ($payment) => ($payment->paymentType?->name ?? __('Not specified')) . ' (' . number_format((float) $payment->amount, 2) . ')')->implode(' + ');
    }

    public function payments()
    {
        return $this->hasMany(InvoicePayment::class);
    }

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
