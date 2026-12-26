<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use App\Models\Concerns\HasSupplier;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Item extends Model
{
    use BelongsToTenant;
    use HasSupplier;

    protected array $visionPhotoPaths = [];

    protected $fillable = [
        'name',
        'code',
        'barcode',
        'input_date',
        'quantity',
        'category_id',
        'supplier_id',
        'each_price',
        'total_cost_price',
        'left_stock',
        'has_variants',
        'is_service',
        'low_stock_alert',
        'image',
    ];

    protected $casts = [
        'input_date' => 'date',
        'has_variants' => 'boolean',
        'is_service' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::deleting(function (Item $item) {
            $item->visionPhotoPaths = $item->photos()->pluck('path')->all();
        });
        static::deleted(function (Item $item) {
            $paths = $item->visionPhotoPaths;
            \Illuminate\Support\Facades\DB::afterCommit(fn () => \Illuminate\Support\Facades\Storage::disk('local')->delete($paths));
        });
        // Every item has a default variant (the item itself), so every sale line can point to a variant
        static::created(function (Item $item) {
            $item->variants()->firstOrCreate(['option_key' => ''], ['is_default' => true, 'left_stock' => (int) $item->left_stock]);
        });
    }

    public function scopeMatchingSearch(Builder $query, ?string $search): Builder
    {
        $term = trim((string) $search);
        if ($term === '') {
            return $query;
        }

        return $query->where(fn ($q) => $q->where('name', 'like', "%{$term}%")
            ->orWhere('code', 'like', "%{$term}%")
            ->orWhere('barcode', $term)
            ->orWhereHas('category', fn ($category) => $category->where('name', 'like', "%{$term}%"))
            ->orWhereHas('variants', fn ($variant) => $variant->where('barcode', $term)->where('active', true)));
    }

    public function scopeForItemList(Builder $query, $search, $startDate, $endDate, $lowStockOnly, string $supplierFilter, ?int $categoryId = null): Builder
    {
        return $query->when($supplierFilter !== '', fn ($q) => $q->where('is_service', false)->filterSupplier($supplierFilter))
            ->when($categoryId, fn ($q) => $q->where('category_id', $categoryId))
            ->when(filled($search), fn ($q) => $q->where(fn ($matches) => $matches
                ->matchingSearch($search)
                ->orWhereHas('aliases', fn ($alias) => $alias->where('normalized', 'like', '%'.ItemAlias::normalize($search).'%'))))
            ->when($startDate && $endDate, function ($query) use ($startDate, $endDate) {
                $query->whereBetween('input_date', [$startDate, $endDate]);
            })
            ->when($lowStockOnly, fn ($query) => $query->lowStock());
    }

    public function scopeForInventory(Builder $query, $date, $quantity, $operator, $search, $categoryId, string $supplierFilter): Builder
    {
        return $query->where('is_service', false)->filterSupplier($supplierFilter)
            ->where('left_stock', in_array($operator, ['>', '>=', '<', '<=', '='], true) ? $operator : '>', $quantity ?: 0)
            ->when($date, fn ($q) => $q->whereDate('input_date', '>=', $date))
            ->when($categoryId, fn ($q) => $q->where('category_id', $categoryId))
            ->when($search !== '', fn ($q) => $q->where(fn ($names) => $names
                ->where('name', 'like', "%{$search}%")->orWhere('code', 'like', "%{$search}%")));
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
        $query->where('is_service', false);
        // Items without sizes: their own alert. Items with sizes: any size at or below its alert.
        return $query->where(fn ($q) => $q
            ->where(fn ($plain) => $plain->where('has_variants', false)
                ->whereNotNull('low_stock_alert')->whereColumn('left_stock', '<=', 'low_stock_alert'))
            ->orWhere(fn ($sized) => $sized->where('has_variants', true)
                ->whereHas('variants', fn ($v) => $v->where('active', true)->where('is_default', false)
                    ->whereNotNull('low_stock_alert')->whereColumn('left_stock', '<=', 'low_stock_alert'))));
    }

    /**
     * Everything running low, one row per item or per size: name, code, left_stock, low_stock_alert.
     */
    public static function lowStockRows(int $limit = 9): array
    {
        $plain = static::query()->where('is_service', false)->where('has_variants', false)
            ->whereNotNull('low_stock_alert')->whereColumn('left_stock', '<=', 'low_stock_alert')
            ->get(['id', 'name', 'code', 'left_stock', 'low_stock_alert'])
            ->map(fn ($i) => (object) ['name' => $i->name, 'code' => $i->code, 'left_stock' => (int) $i->left_stock, 'low_stock_alert' => (int) $i->low_stock_alert]);

        $sizes = ItemVariant::query()->with('item:id,name,code')
            ->where('active', true)->where('is_default', false)
            ->whereNotNull('low_stock_alert')->whereColumn('left_stock', '<=', 'low_stock_alert')
            ->whereHas('item', fn ($q) => $q->where('has_variants', true))
            ->get()
            ->map(fn ($v) => (object) ['name' => $v->item->name.' ('.$v->label.')', 'code' => $v->item->code, 'left_stock' => (int) $v->left_stock, 'low_stock_alert' => (int) $v->low_stock_alert]);

        $rows = $plain->concat($sizes)
            ->sortBy([['left_stock', 'asc'], [fn ($a, $b) => ($b->low_stock_alert - $b->left_stock) <=> ($a->low_stock_alert - $a->left_stock)]])
            ->values();

        return ['count' => $rows->count(), 'rows' => $rows->take($limit)->all()];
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

    public function photos()
    {
        return $this->hasMany(ItemPhoto::class);
    }

    public function aliases()
    {
        return $this->hasMany(ItemAlias::class);
    }

    public function replaceAliases(array $aliases): void
    {
        \Illuminate\Support\Facades\DB::transaction(function () use ($aliases) {
            $this->aliases()->delete();
            foreach ($aliases as $alias) {
                $this->aliases()->create(['alias' => $alias]);
            }
        });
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

    public function referencePrices(): array
    {
        $levels = \App\Support\ItemSizes::priceUnits()->keyBy('level');
        $this->loadMissing('unitPrices');
        $prices = $this->unitPrices->pluck('price', 'unit_id');
        $result = [];
        foreach (['retail', 'wholesale'] as $level) {
            $unitId = $levels->get($level)?->id;
            $result[$level] = $unitId !== null && isset($prices[$unitId]) ? (float) $prices[$unitId] : null;
        }
        return $result;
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
