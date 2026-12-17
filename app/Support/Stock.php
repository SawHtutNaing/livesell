<?php

namespace App\Support;

use App\Models\Item;
use App\Models\ItemVariant;

/**
 * How much an invoice line takes off (or puts back into) items.left_stock.
 *
 * The shop's rule: stock moves by the line's quantity only. The unit (ထည်, ဒါဇင်, 3ထည် …)
 * sets the price; its count is not multiplied into stock.
 */
class Stock
{
    /** Stock taken by a quantity of any unit: the quantity itself. */
    public static function pieces(?int $unitId, $quantity): int
    {
        return (int) round((float) $quantity);
    }

    /**
     * Total stock per item for invoice lines (the same item can be on several lines).
     *
     * @param  iterable<array{item_id:mixed, unit_id:mixed, quantity:mixed}>  $lines
     * @return array<int, int>
     */
    public static function piecesByItem(iterable $lines): array
    {
        $totals = [];
        foreach ($lines as $line) {
            $itemId = (int) ($line['item_id'] ?? 0);
            if (! $itemId) {
                continue;
            }
            $totals[$itemId] = ($totals[$itemId] ?? 0) + static::pieces((int) ($line['unit_id'] ?? 0), $line['quantity'] ?? 0);
        }

        return $totals;
    }

    /**
     * Change stock by $delta (negative = out) for an item, or one of its sizes/colours.
     *
     * Items without variants keep their stock on the item (as before). Items with variants
     * keep it on each variant, and the item's stock is their total.
     */
    public static function move(int $itemId, ?int $variantId, int $delta): void
    {
        if ($delta === 0) {
            return;
        }

        $item = Item::lockForUpdate()->find($itemId);
        if (! $item || $item->is_service) {
            return;
        }

        if (! $item->has_variants) {
            $item->increment('left_stock', $delta);
            return;
        }

        $variant = $variantId
            ? ItemVariant::where('item_id', $item->id)->lockForUpdate()->find($variantId)
            : null;
        $variant ??= $item->defaultVariant();

        $variant->increment('left_stock', $delta);
        static::syncItem($item);
    }

    /** An item with variants: its stock is the total of its variants. */
    public static function syncItem(Item $item): void
    {
        if ($item->has_variants) {
            $item->forceFill(['left_stock' => (int) ItemVariant::where('item_id', $item->id)->sum('left_stock')])->save();
        }
    }

    /** Stock available for a variant (or the item, when it has no variants). */
    public static function available(int $itemId, ?int $variantId): int
    {
        $item = Item::find($itemId);
        if (! $item || $item->is_service) {
            return 0;
        }
        if (! $item->has_variants || ! $variantId) {
            return $item->has_variants ? (int) $item->defaultVariant()->left_stock : (int) $item->left_stock;
        }

        return (int) (ItemVariant::where('item_id', $item->id)->whereKey($variantId)->value('left_stock') ?? 0);
    }

    /**
     * Total quantity per item+variant for invoice lines, keyed "itemId:variantId".
     *
     * @return array<string, int>
     */
    public static function piecesByVariant(iterable $lines): array
    {
        $totals = [];
        foreach ($lines as $line) {
            $itemId = (int) ($line['item_id'] ?? 0);
            if (! $itemId) {
                continue;
            }
            $key = $itemId . ':' . (int) ($line['item_variant_id'] ?? 0);
            $totals[$key] = ($totals[$key] ?? 0) + static::pieces(null, $line['quantity'] ?? 0);
        }

        return $totals;
    }

    /** Latest cost price from a stock-in: on the size/colour for items with variants, else on the item. */
    public static function setCost(int $itemId, ?int $variantId, float $cost): void
    {
        $item = Item::find($itemId);
        if (! $item || $item->is_service) {
            return;
        }
        $variant = $variantId ? ItemVariant::where('item_id', $itemId)->find($variantId) : null;
        if ($item->has_variants && $variant && ! $variant->is_default) {
            $variant->update(['cost_price' => round($cost, 2)]);
        } else {
            $item->update(['each_price' => round($cost, 2)]);
        }
    }
}
