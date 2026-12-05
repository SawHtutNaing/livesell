<?php

namespace App\Support;

use App\Models\Item;
use App\Models\ItemLog;
use App\Models\ItemUnit;
use App\Models\ItemVariant;
use App\Models\ItemVariantPrice;
use App\Models\Log;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * "Delete all items": removes every item of the current shop and everything that belongs to them:
 *
 * - their sizes / colours, retail and wholesale prices, barcodes, images and stock log
 * - every sale and refund invoice (they are made of items), with payments and loyalty points
 *
 * Customers, categories, owners, units, expenses and settings are kept.
 */
class ItemCleaner
{
    /**
     * @return array{items: int, invoices: int}
     */
    public static function wipeAll(): array
    {
        $images = Item::query()->whereNotNull('image')->pluck('image')->all();

        $done = DB::transaction(function () {
            // 1. Sales and refunds (lines point to items)
            $invoices = InvoiceCleaner::wipeAll();

            // Clear retired-module rows from older installations before deleting their items.
            foreach (['supplier_payments', 'purchase_items', 'purchases'] as $table) {
                DB::table($table)->where('tenant_id', Tenancy::id())->delete();
            }

            // 3. The items with their sizes, prices, stock log and activity log
            $itemIds = Item::query()->pluck('id');
            $variantIds = ItemVariant::query()->whereIn('item_id', $itemIds)->pluck('id');
            ItemVariantPrice::query()->whereIn('item_variant_id', $variantIds)->delete();
            ItemLog::query()->whereIn('item_id', $itemIds)->delete();
            ItemVariant::query()->whereKey($variantIds)->delete();
            ItemUnit::query()->whereIn('item_id', $itemIds)->delete();
            Log::query()->whereIn('loggable_type', [Item::class, ItemVariant::class])->delete();
            Item::query()->whereKey($itemIds)->delete();

            return ['items' => $itemIds->count(), 'invoices' => $invoices['invoices'] + $invoices['refunds']];
        });

        // Image files go once the rows are gone
        foreach ($images as $path) {
            Storage::disk('public')->delete($path);
        }

        return $done;
    }
}
