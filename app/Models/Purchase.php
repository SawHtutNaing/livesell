<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Goods bought from a supplier. Its lines put stock in; whatever is not paid yet is owed (payable).
 */
class Purchase extends Model
{
    use BelongsToTenant;

    protected $fillable = ['purchase_number', 'supplier_id', 'purchase_date', 'baht_exchange_rate', 'due_date', 'total', 'paid_amount', 'note', 'user_id'];

    protected $casts = [
        'purchase_date' => 'date',
        'baht_exchange_rate' => 'decimal:6',
        'due_date' => 'date',
        'total' => 'decimal:2',
        'paid_amount' => 'decimal:2',
    ];

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(PurchaseItem::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(SupplierPayment::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function balance(): float
    {
        return max(0, round((float) $this->total - (float) $this->paid_amount, 2));
    }

    /**
     * Purchases not fully paid yet.
     */
    public function scopeUnpaid(Builder $query): Builder
    {
        return $query->whereColumn('paid_amount', '<', 'total');
    }
}
