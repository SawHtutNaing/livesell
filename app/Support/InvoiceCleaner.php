<?php

namespace App\Support;

use App\Models\Buyer;
use App\Models\BuyerPointLog;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\InvoicePayment;
use App\Models\Item;
use App\Models\Log;
use Illuminate\Support\Facades\DB;

/**
 * "Clean all invoices": removes every sell and refund invoice of the current shop and
 * everything that belongs to them, as if each had been deleted one by one:
 *
 * - stock: what sales took off goes back; what restocked refunds put back comes off again
 * - invoice lines, payments (receivables) and refunds
 * - loyalty points earned or used on invoices (manual point changes stay)
 * - the invoice activity log
 *
 * Items, customers, purchases, suppliers and expenses are kept.
 */
class InvoiceCleaner
{
    /**
     * @return array{invoices: int, refunds: int, items_restocked: int}
     */
    public static function wipeAll(): array
    {
        return DB::transaction(function () {
            $invoiceIds = Invoice::query()->pluck('id');

            // 1. Stock: + sold quantity, − quantity that restocked refunds had put back
            $stockBack = InvoiceItem::query()
                ->join('invoices', 'invoice_items.invoice_id', '=', 'invoices.id')
                ->whereIn('invoice_items.invoice_id', $invoiceIds)
                ->where(fn ($q) => $q->where('invoices.invoice_type', 'sell')
                    ->orWhere(fn ($r) => $r->where('invoices.invoice_type', 'return')->where('invoices.restocked', true)))
                ->groupBy('invoice_items.item_id')
                ->selectRaw("invoice_items.item_id, SUM(CASE WHEN invoices.invoice_type = 'return' THEN -1 ELSE 1 END * invoice_items.quantity) AS qty")
                ->pluck('qty', 'item_id');

            foreach ($stockBack as $itemId => $qty) {
                if ((int) $qty !== 0) {
                    Item::whereKey($itemId)->increment('left_stock', (int) $qty);
                }
            }

            // 2. Loyalty points from invoices go; each customer keeps their manual changes
            $fromInvoices = fn ($q) => $q->whereNotNull('invoice_id')->orWhereIn('type', ['earn', 'redeem', 'reverse']);
            $buyerIds = BuyerPointLog::query()->where($fromInvoices)->distinct()->pluck('buyer_id');
            BuyerPointLog::query()->where($fromInvoices)->delete();
            foreach (Buyer::whereIn('id', $buyerIds)->get() as $buyer) {
                $buyer->update(['points' => max(0, (int) BuyerPointLog::where('buyer_id', $buyer->id)->sum('change'))]);
            }

            // 3. The invoice activity log
            Log::query()->where('loggable_type', Invoice::class)->delete();

            // 4. Refunds first, then sales; lines and payments go with them (cascade)
            $refunds = Invoice::query()->where('invoice_type', 'return')->count();
            $invoices = Invoice::query()->where('invoice_type', '!=', 'return')->count();
            InvoicePayment::query()->whereIn('invoice_id', $invoiceIds)->delete();
            InvoiceItem::query()->whereIn('invoice_id', $invoiceIds)->delete();
            Invoice::query()->where('invoice_type', 'return')->delete();
            Invoice::query()->delete();

            return ['invoices' => $invoices, 'refunds' => $refunds, 'items_restocked' => $stockBack->filter()->count()];
        });
    }
}
