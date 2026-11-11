<?php

namespace App\Support;

use App\Models\Item;
use App\Models\ItemUnit;
use App\Models\Unit;

/** Shared by the item form and the Excel import: which unit a size's sell price is for. */
class ItemSizes
{
    /** The item's cheapest unit, else the shop's first unit (made when the shop has none). */
    public static function baseUnitId(?Item $item): int
    {
        $id = $item ? $item->unitPrices()->orderBy('price')->value('unit_id') : null;

        return (int) ($id ?? Unit::orderBy('id')->value('id') ?? Unit::create(['name' => 'ထည်'])->id);
    }

    public const RETAIL = 'လက်လီ';
    public const WHOLESALE = 'လက်ကား';

    /**
     * The two sell prices of the item form and the Excel import: retail and wholesale.
     * Each is a unit (units carry no count, the seller picks one and its price is used):
     * retail = the unit named လက်လီ, else the shop's first unit; wholesale = the unit named လက်ကား.
     * With $create, the missing ones are made.
     *
     * @return \Illuminate\Support\Collection<int, Unit> each with ->level 'retail' / 'wholesale'
     */
    public static function priceUnits(bool $create = false)
    {
        $wholesale = Unit::where('name', self::WHOLESALE)->orderBy('id')->first();
        $retail = Unit::where('name', self::RETAIL)->orderBy('id')->first()
            ?? Unit::when($wholesale, fn ($q) => $q->whereKeyNot($wholesale->id))->orderBy('id')->first();

        if ($create) {
            $retail ??= Unit::create(['name' => self::RETAIL]);
            $wholesale ??= Unit::create(['name' => self::WHOLESALE]);
        }

        return collect(['retail' => $retail, 'wholesale' => $wholesale])
            ->filter()
            ->map(fn (Unit $u, $level) => tap($u, fn ($u) => $u->level = $level))
            ->values();
    }

    /** "Retail price" / "Wholesale price" for the two levels, keyed by unit id. */
    public static function levelLabels(bool $create = false): array
    {
        return static::priceUnits($create)
            ->mapWithKeys(fn ($u) => [$u->id => $u->level === 'wholesale' ? __('Wholesale price') : __('Retail price')])
            ->all();
    }

    /** Set the item's price for a unit (null = the item is not sold at that level). */
    public static function setUnitPrice(Item $item, int $unitId, ?float $price): void
    {
        $price === null
            ? ItemUnit::where('item_id', $item->id)->where('unit_id', $unitId)->delete()
            : ItemUnit::updateOrCreate(['item_id' => $item->id, 'unit_id' => $unitId], ['price' => round($price, 2)]);
    }

    /** Make sure the item has a price row for the unit (sizes are sold by it). */
    public static function ensureUnitPrice(Item $item, int $unitId, float $price): void
    {
        if (! ItemUnit::where('item_id', $item->id)->where('unit_id', $unitId)->exists()) {
            ItemUnit::create(['item_id' => $item->id, 'unit_id' => $unitId, 'price' => round($price, 2)]);
        }
    }
}
