<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class Item extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'name',
        'code',
        'barcode',
        'input_date',
        'quantity',
        'category_id',
        'each_price',
        'total_cost_price',
        'left_stock',
        'has_variants',
        'low_stock_alert',
        'image',
        'owner_id',
    ];

    protected $casts = [
        'input_date' => 'date',
        'has_variants' => 'boolean',
    ];

    protected static function booted(): void
    {
        // Every item has a default variant (the item itself), so every sale line can point to a variant
        static::created(function (Item $item) {
            $item->variants()->firstOrCreate(['option_key' => ''], ['is_default' => true, 'left_stock' => (int) $item->left_stock]);
        });
    }

    public function variants()
    {
        return $this->hasMany(ItemVariant::class)->orderByDesc('is_default')->orderBy('position')->orderBy('id');
    }

    /** Sizes / colours that can be sold (the item's default one when it has none). */
    public function sellableVariants()
    {
        return $this->has_variants
            ? $this->variants()->where('active', true)->where(fn ($q) => $q->where('is_default', false)->orWhere('left_stock', '>', 0))
            : $this->variants()->where('is_default', true);
    }

    public function defaultVariant(): ItemVariant
    {
        return $this->variants()->where('is_default', true)->first()
            ?? $this->variants()->create(['is_default' => true, 'left_stock' => (int) $this->left_stock]);
    }

    /**
     * What a scanned code points to: a variant's barcode first, then the item's barcode or code
     * (giving its default variant; for an item with sizes the seller then picks one).
     */
    public static function findVariantByScan(string $code): ?ItemVariant
    {
        $code = trim($code);
        if ($code === '') {
            return null;
        }

        $variant = ItemVariant::with('item')->where('barcode', $code)->where('active', true)->first();
        if ($variant) {
            return $variant;
        }

        $item = static::findByScan($code);

        return $item?->defaultVariant()->setRelation('item', $item);
    }

    /**
     * Items whose stock (pieces) is at or below the minimum set for them.
     */
    public function scopeLowStock($query)
    {
        return $query->whereNotNull('low_stock_alert')->whereColumn('left_stock', '<=', 'low_stock_alert');
    }

    /**
     * The item with this barcode (or, if none, this shop code). Used by barcode scanners,
     * which type the code and press Enter.
     */
    public static function findByScan(string $code): ?self
    {
        $code = trim($code);
        if ($code === '') {
            return null;
        }

        return static::where('barcode', $code)->first() ?? static::where('code', $code)->first();
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function owner()
    {
        return $this->belongsTo(Owner::class);
    }

    public function invoiceItems()
    {
        return $this->hasMany(InvoiceItem::class);
    }

    // Accessor to get total sold quantity
    public function getTotalSoldQuantityAttribute()
    {
        return $this->invoiceItems->sum('quantity');
    }

    public function unitPrices()
{
    return $this->hasMany(ItemUnit::class);
}

public function units()
{
    return $this->belongsToMany(Unit::class, 'item_unit')
        ->withPivot('id', 'price')
        ->withTimestamps();
}

public function logs()
{
    return $this->hasMany(ItemLog::class)->latest();
}
}
