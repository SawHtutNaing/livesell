<?php

namespace App\Support;

use App\Models\Item;
use App\Models\ItemUnit;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class Stock
{
    public static function pieces(?int $unitId, $quantity): int
    {
        return (int) $quantity;
    }

    public static function piecesByItem(iterable $lines): array
    {
        $totals = [];
        foreach ($lines as $line) {
            $key = (int) $line['item_id'];
            $totals[$key] = ($totals[$key] ?? 0) + (int) $line['quantity'];
        }
        return $totals;
    }

    public static function piecesByUnit(iterable $lines): array
    {
        $totals = [];
        foreach ($lines as $line) {
            $key = $line['item_id'] . ':' . (int) ($line['unit_id'] ?? 0);
            $totals[$key] = ($totals[$key] ?? 0) + (int) $line['quantity'];
        }
        return $totals;
    }

    public static function move(int $itemId, ?int $unitId, int $delta): void
    {
        DB::transaction(function () use ($itemId, $unitId, $delta) {
            $item = Item::lockForUpdate()->findOrFail($itemId);
            $row = ItemUnit::where('item_id', $itemId)->where('unit_id', $unitId)->lockForUpdate()->first();
            if (! $row || $row->left_stock + $delta < 0) {
                throw ValidationException::withMessages(['invoiceItems' => __('Not enough stock for the selected unit.')]);
            }
            $row->increment('left_stock', $delta);
            static::syncItem($item);
        });
    }

    public static function syncItem(Item $item): void
    {
        $rows = $item->unitPrices()->get();
        $item->forceFill(['left_stock' => $rows->sum('left_stock'),
            'quantity' => $rows->sum('quantity'),
            'total_cost_price' => $rows->sum(fn ($r) => $r->left_stock * (float) $r->cost_price)])->save();
    }

    public static function available(int $itemId, ?int $unitId): int
    {
        return (int) ItemUnit::where('item_id', $itemId)->where('unit_id', $unitId)->value('left_stock');
    }

    public static function setCost(int $itemId, ?int $unitId, float $cost): void
    {
        ItemUnit::where('item_id', $itemId)->where('unit_id', $unitId)->update(['cost_price' => round($cost, 2)]);
        static::syncItem(Item::findOrFail($itemId));
    }
}
