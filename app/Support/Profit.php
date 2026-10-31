<?php

namespace App\Support;

use App\Models\ExpenseDetail;
use App\Models\Invoice;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Profit for a period, using the cost price saved on each invoice line when it was sold
 * (invoice_items.unit_cost, per piece), so a later cost change does not rewrite old profit.
 *
 *   Sales − Refunds = Net sales
 *   Net sales − Cost of goods sold = Gross profit
 *   Gross profit − Expenses = Net profit
 */
class Profit
{
    /**
     * @return array{sales: float, refunds: float, net_sales: float, discounts: float, cogs: float, gross_profit: float, expenses: float, net_profit: float}
     */
    public static function summary(CarbonInterface $start, CarbonInterface $end): array
    {
        $sales = (float) Invoice::whereBetween('received_date', [$start, $end])->where('invoice_type', 'sell')->sum('net_total');
        $refunds = (float) Invoice::whereBetween('received_date', [$start, $end])->where('invoice_type', 'return')->sum('net_total');
        $discounts = (float) Invoice::whereBetween('received_date', [$start, $end])->where('invoice_type', 'sell')->sum('discount');
        $expenses = (float) ExpenseDetail::whereBetween('date', [$start, $end])->sum('amount');
        $cogs = static::costOfGoodsSold($start, $end);

        $netSales = $sales - $refunds;
        $gross = $netSales - $cogs;

        return [
            'sales' => round($sales, 2),
            'refunds' => round($refunds, 2),
            'net_sales' => round($netSales, 2),
            'discounts' => round($discounts, 2), // already taken off sales; shown for information
            'cogs' => round($cogs, 2),
            'gross_profit' => round($gross, 2),
            'expenses' => round($expenses, 2),
            'net_profit' => round($gross - $expenses, 2),
        ];
    }

    /**
     * What the pieces sold cost the shop, less the cost of refunded pieces that went back on the shelf.
     * (Refunded items that were not restocked, e.g. damaged, stay a cost.)
     */
    public static function costOfGoodsSold(CarbonInterface $start, CarbonInterface $end): float
    {
        return (float) DB::table('invoice_items')
            ->join('invoices', 'invoice_items.invoice_id', '=', 'invoices.id')
            ->leftJoin('units', 'invoice_items.unit_id', '=', 'units.id')
            ->leftJoin('items', 'invoice_items.item_id', '=', 'items.id')
            ->where('invoices.tenant_id', Tenancy::id())
            ->whereBetween('invoices.received_date', [$start, $end])
            ->where(fn ($q) => $q->where('invoices.invoice_type', 'sell')
                ->orWhere(fn ($r) => $r->where('invoices.invoice_type', 'return')->where('invoices.restocked', true)))
            ->sum(DB::raw("CASE WHEN invoices.invoice_type = 'return' THEN -1 ELSE 1 END
                * invoice_items.quantity
                * CASE WHEN units.count > 0 THEN units.count ELSE 1 END
                * COALESCE(invoice_items.unit_cost, items.each_price, 0)"));
    }
}
