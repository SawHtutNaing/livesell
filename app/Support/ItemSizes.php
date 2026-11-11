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

    /**
     * The shop's units, used as its price levels (e.g. လက်လီ / လက်ကား, or ထည် / ဒါဇင်).
     * Units carry no count: the seller picks one and its price is used.
     *
     * @return \Illuminate\Support\Collection<int, Unit>
     */
    public static function priceUnits(bool $create = false)
    {
        $units = Unit::orderBy('id')->get();
        if ($units->isEmpty() && $create) {
            $units = collect([Unit::create(['name' => 'ထည်'])]);
        }

        return $units;
    }

    /** Make sure the item has a price row for the unit (sizes are sold by it). */
    public static function ensureUnitPrice(Item $item, int $unitId, float $price): void
    {
        if (! ItemUnit::where('item_id', $item->id)->where('unit_id', $unitId)->exists()) {
            ItemUnit::create(['item_id' => $item->id, 'unit_id' => $unitId, 'price' => round($price, 2)]);
        }
    }
}
