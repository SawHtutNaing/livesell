<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One sellable version of an item (e.g. "M / Blue"). Size and colour are both optional:
 * a shop that does not use colours only fills in sizes, and the item's default variant has neither.
 */
class ItemVariant extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'item_id', 'size', 'color', 'option_key', 'is_default', 'active',
        'barcode', 'cost_price', 'left_stock', 'low_stock_alert', 'position',
    ];

    protected $casts = [
        'is_default' => 'boolean',
        'active' => 'boolean',
        'cost_price' => 'decimal:2',
        'left_stock' => 'integer',
    ];

    protected static function booted(): void
    {
        static::saving(function (ItemVariant $variant) {
            $variant->size = static::clean($variant->size);
            $variant->color = static::clean($variant->color);
            $variant->option_key = static::key($variant->size, $variant->color);
            $variant->barcode = static::clean($variant->barcode);
        });
    }

    public static function clean(?string $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }

    /** "size|color" in lower case, so "M / Blue" and "m / blue" count as the same pair. */
    public static function key(?string $size, ?string $color): string
    {
        $size = mb_strtolower(trim((string) $size));
        $color = mb_strtolower(trim((string) $color));

        return ($size === '' && $color === '') ? '' : $size . '|' . $color;
    }

    /** "M / Blue", "M", "Blue", or "" for the item itself. Shows what was saved, even if the shop later turned an option off. */
    public function getLabelAttribute(): string
    {
        return implode(' / ', array_filter([$this->size, $this->color], fn ($v) => $v !== null && $v !== ''));
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    public function prices(): HasMany
    {
        return $this->hasMany(ItemVariantPrice::class);
    }

    /** Cost of one, for profit: its own, else the item's. */
    public function cost(): float
    {
        return (float) ($this->cost_price ?? $this->item?->each_price ?? 0);
    }

    /** Selling price for a unit: its own, else the item's price for that unit. */
    public function priceFor(int $unitId): ?float
    {
        $own = $this->relationLoaded('prices')
            ? $this->prices->firstWhere('unit_id', $unitId)
            : $this->prices()->where('unit_id', $unitId)->first();
        if ($own) {
            return (float) $own->price;
        }

        $base = ItemUnit::where('item_id', $this->item_id)->where('unit_id', $unitId)->value('price');

        return $base === null ? null : (float) $base;
    }

    /** Stock of this variant: items without variants keep their stock on the item. */
    public function stock(): int
    {
        return $this->item && ! $this->item->has_variants ? (int) $this->item->left_stock : (int) $this->left_stock;
    }
}
