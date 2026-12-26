<?php
namespace App\Support;

use App\Models\Item;
use Illuminate\Support\Facades\DB;

class Inventory
{
    public static function query()
    {
        $sold = DB::table('invoice_items')->join('invoices', 'invoices.id', '=', 'invoice_items.invoice_id')
            ->whereColumn('invoice_items.item_id', 'items.id')->whereColumn('invoice_items.unit_id', 'item_unit.unit_id')
            ->where('invoices.invoice_type', 'sell')->selectRaw('MAX(invoices.received_date)');
        return Item::query()->join('item_unit', 'item_unit.item_id', '=', 'items.id')
            ->join('units', 'units.id', '=', 'item_unit.unit_id')
            ->select('items.*', 'item_unit.id as stock_row_id', 'item_unit.unit_id', 'units.name as unit_name',
                'item_unit.left_stock', 'item_unit.quantity', 'item_unit.cost_price as each_price',
                'item_unit.price as retail_price', 'item_unit.medium_price', 'item_unit.wholesale_price', 'item_unit.special_price')
            ->selectSub($sold, 'last_sold_at');
    }

    public static function totals($query): array
    {
        return (clone $query)->reorder()->select('units.name as unit_name')->selectRaw('SUM(item_unit.left_stock) as stock_total')
            ->groupBy('units.name')->get()->mapWithKeys(fn ($r) => [$r->unit_name => (int) $r->stock_total])->all();
    }

    public static function value($query): float
    {
        return (float) (clone $query)->sum(DB::raw('item_unit.left_stock * item_unit.cost_price'));
    }
}
