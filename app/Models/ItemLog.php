<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use App\Models\Concerns\HasSupplier;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class ItemLog extends Model
{
    use BelongsToTenant;
    use HasSupplier;

    protected $fillable = [
        'item_id',
        'supplier_id',
        'item_variant_id',
        'user_id',
        'type',
        'quantity',
        'each_price',
        'baht_exchange_rate',
        'total_cost_price',
        'note',
    ];

    protected $casts = [
        'each_price' => 'decimal:2',
        'baht_exchange_rate' => 'decimal:6',
        'total_cost_price' => 'decimal:2',
    ];

    public function item()
    {
        return $this->belongsTo(Item::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function variant()
    {
        return $this->belongsTo(ItemVariant::class, 'item_variant_id');
    }

    public function purchaseItem()
    {
        return $this->hasOne(PurchaseItem::class, 'item_log_id');
    }

    // A purchase owns its supplier. Only opening stock and manual receipts use the log's own supplier.
    public function stockSupplierName(): ?string
    {
        return $this->purchaseItem?->purchase?->supplierLabel() ?? $this->supplier?->name;
    }

    public function scopeForStockSupplier(Builder $query, string $filter): Builder
    {
        if ($filter === '') {
            return $query;
        }

        return $query->where('type', 'in')->where(fn ($logs) => $logs
            ->whereHas('purchaseItem.purchase', fn ($purchase) => $purchase->filterSupplier($filter))
            ->orWhere(fn ($manual) => $manual->doesntHave('purchaseItem')->filterSupplier($filter)));
    }
}
