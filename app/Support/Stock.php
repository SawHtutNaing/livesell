<?php

namespace App\Support;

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
}
