<?php

namespace App\Support;

use App\Models\Item;
use App\Models\ItemLog;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * One-off repair for sales made before stock was counted in pieces.
 *
 * Before the fix, selling 1 ဒါဇင် (12 pieces) took only 1 off left_stock, and
 * restocking a refunded ဒါဇင် put only 1 back. For each such line the stock is out by
 * quantity × (unit count − 1). This works that out per item and, when applied, corrects
 * left_stock with an Items → Log entry so the change can be seen.
 */
class UnitStockRepair
{
    /**
     * @return Collection<int, object{item_id:int, name:string, code:string, stock:int, change:int, after:int}>
     */
    public static function plan(int $tenantId, CarbonInterface $before): Collection
    {
        $changes = DB::table('invoice_items')
            ->join('invoices', 'invoice_items.invoice_id', '=', 'invoices.id')
            ->join('units', 'invoice_items.unit_id', '=', 'units.id')
            ->where('invoices.tenant_id', $tenantId)
            ->where('units.count', '>', 1)
            ->where('invoice_items.created_at', '<', $before)
            ->where(fn ($q) => $q->where('invoices.invoice_type', 'sell')
                ->orWhere(fn ($r) => $r->where('invoices.invoice_type', 'return')->where('invoices.restocked', true)))
            ->groupBy('invoice_items.item_id')
            ->select('invoice_items.item_id')
            ->selectRaw("SUM(CASE WHEN invoices.invoice_type = 'return' THEN 1 ELSE -1 END * invoice_items.quantity * (units.count - 1)) AS stock_change")
            ->pluck('stock_change', 'item_id');

        $items = Tenancy::runAs($tenantId, fn () => Item::whereIn('id', $changes->keys())->get(['id', 'name', 'code', 'left_stock'])->keyBy('id'));

        return $changes
            ->filter(fn ($change) => (int) $change !== 0)
            ->map(function ($change, $itemId) use ($items) {
                $item = $items->get($itemId);

                return (object) [
                    'item_id' => (int) $itemId,
                    'name' => $item->name ?? '?',
                    'code' => $item->code ?? '',
                    'stock' => (int) ($item->left_stock ?? 0),
                    'change' => (int) $change,
                    'after' => (int) ($item->left_stock ?? 0) + (int) $change,
                ];
            })
            ->filter(fn ($row) => $items->has($row->item_id))
            ->values();
    }

    /**
     * Apply the plan. Stock never goes below 0 (whatever is left over is reported back).
     */
    public static function apply(int $tenantId, CarbonInterface $before, ?int $userId = null): Collection
    {
        return Tenancy::runAs($tenantId, function () use ($tenantId, $before, $userId) {
            return DB::transaction(function () use ($tenantId, $before, $userId) {
                $plan = static::plan($tenantId, $before);

                foreach ($plan as $row) {
                    $item = Item::lockForUpdate()->find($row->item_id);
                    $change = max($row->change, -$item->left_stock); // not below 0
                    $row->after = $item->left_stock + $change;

                    if ($change === 0) {
                        continue;
                    }

                    ItemLog::create([
                        'item_id' => $item->id,
                        'user_id' => $userId,
                        'type' => $change < 0 ? 'out' : 'in',
                        'quantity' => abs($change),
                        'each_price' => $item->each_price,
                        'total_cost_price' => round(abs($change) * (float) $item->each_price, 2),
                        'note' => 'Stock fix: earlier ဒါဇင် (multi-piece) sales were counted as 1 piece',
                    ]);

                    $item->left_stock += $change;
                    $item->save();
                }

                return $plan;
            });
        });
    }
}
