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
    public const MEDIUM = 'လက်လတ်';
    public const WHOLESALE = 'လက်ကား';

    /** The price levels, highest first: level => unit name. */
    public const LEVELS = ['retail' => self::RETAIL, 'medium' => self::MEDIUM, 'wholesale' => self::WHOLESALE];

    /** "Retail price" / "Medium price" / "Wholesale price" */
    public static function label(string $level): string
    {
        return match ($level) {
            'medium' => __('Medium price'),
            'wholesale' => __('Wholesale price'),
            default => __('Retail price'),
        };
    }

    /**
     * The sell prices of the item form, the sizes and the Excel import: retail, medium, wholesale.
     * Each is a unit (units carry no count, the seller picks one and its price is used):
     * the unit named လက်လီ / လက်လတ် / လက်ကား; retail falls back to the shop's first other unit,
     * so prices from before keep working. With $create, the missing ones are made.
     *
     * @return \Illuminate\Support\Collection<int, Unit> each with ->level 'retail' / 'medium' / 'wholesale'
     */
    public static function priceUnits(bool $create = false)
    {
        $found = [];
        foreach (self::LEVELS as $level => $name) {
            $found[$level] = Unit::where('name', $name)->orderBy('id')->first();
        }
        $found['retail'] ??= Unit::whereNotIn('id', array_filter([$found['medium']?->id, $found['wholesale']?->id]))->orderBy('id')->first();

        if ($create) {
            foreach (self::LEVELS as $level => $name) {
                $found[$level] ??= Unit::create(['name' => $name]);
            }
        }

        return collect($found)
            ->filter()
            ->map(fn (Unit $u, $level) => tap($u, fn ($u) => $u->level = $level))
            ->values();
    }

    /** The level labels, keyed by unit id, highest price first. */
    public static function levelLabels(bool $create = false): array
    {
        return static::priceUnits($create)
            ->mapWithKeys(fn ($u) => [$u->id => static::label($u->level)])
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
