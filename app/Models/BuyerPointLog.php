<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BuyerPointLog extends Model
{
    use BelongsToTenant;

    public const TYPES = [
        'earn' => 'Earned',
        'redeem' => 'Used',
        'adjust' => 'Adjusted',
        'reverse' => 'Invoice deleted',
    ];

    protected $fillable = ['buyer_id', 'invoice_id', 'invoice_number', 'user_id', 'type', 'change', 'balance_after', 'note'];

    public function buyer(): BelongsTo
    {
        return $this->belongsTo(Buyer::class);
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
