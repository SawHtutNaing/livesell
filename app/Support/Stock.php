<?php

namespace App\Support;

use App\Models\Unit;

/**
 * Stock (items.left_stock) is always kept in pieces (ထည်), the smallest unit.
 * A line sold in a bigger unit (ဒါဇင် = 12) takes quantity × unit count pieces.
 */
class Stock
{
    /** How many pieces one of this unit holds (never less than 1). */
    public static function unitCount(?int $unitId): int
    {
        if (! $unitId) {
            return 1;
        }

        return max(1, (int) (Unit::whereKey($unitId)->value('count') ?? 1));
    }

    /** Pieces for a quantity of a unit. */
    public static function pieces(?int $unitId, $quantity): int
    {
        return (int) round((float) $quantity * static::unitCount($unitId));
    }

    /**
     * Total pieces per item for invoice lines (the same item can be on several lines).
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
