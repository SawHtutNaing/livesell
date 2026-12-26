<?php

namespace App\Support;

use App\Models\Item;
use App\Models\ItemLog;
use App\Models\ItemVariantPrice;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\Supplier;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Buying stock from a supplier: each line becomes a stock-in log (same as Items → Log),
 * and whatever is not paid at once is owed to the supplier.
 */
class Purchasing
{
    /**
     * @param  array{supplier_id:?int, purchase_date:string, due_date:?string, note:?string}  $header
     * @param  array<int, array{item_id:int, quantity:int, unit_cost:float, sell_price?:numeric-string|float|null}>  $lines
     */
    public static function create(array $header, array $lines, float $paidNow, ?int $paymentTypeId): Purchase
    {
        return DB::transaction(function () use ($header, $lines, $paidNow, $paymentTypeId) {
            $supplier = isset($header['supplier_id']) ? Supplier::sharedLock()->find($header['supplier_id']) : null;
            if (isset($header['supplier_id']) && ! $supplier) {
                throw ValidationException::withMessages(['supplier_id' => __('This supplier is unavailable. Choose another supplier.')]);
            }
            $total = round(collect($lines)->sum(fn ($l) => (int) $l['quantity'] * (float) $l['unit_cost']), 2);

            $purchase = Purchase::create($header + [
                'total' => $total,
                'paid_amount' => 0,
                'user_id' => Auth::id(),
            ]);
            $purchase->update(['purchase_number' => 'PO' . str_pad($purchase->id, 6, '0', STR_PAD_LEFT)]);
            $supplierName = $purchase->setRelation('supplier', $supplier)->supplierLabel();

            $retailId = null;
            $updatedPrices = [];
            foreach ($lines as $index => $line) {
                $item = Item::lockForUpdate()->findOrFail($line['item_id']);
                if ($item->is_service) {
                    throw ValidationException::withMessages(['lines' => __('Services do not have stock or purchase costs.')]);
                }
                $qty = (int) $line['quantity'];
                $cost = round((float) $line['unit_cost'], 2);

                $variantId = $item->has_variants ? (int) ($line['item_variant_id'] ?? 0) : 0;
                if ($item->has_variants && ! $item->variants()->where('active', true)->where('is_default', false)
                    ->whereKey($variantId)->lockForUpdate()->first()) {
                    throw ValidationException::withMessages(["lines.$index.item_variant_id" => __('Choose a size / colour.')]);
                }
                $variantId = $variantId ?: $item->defaultVariant()->id;

                // Only explicit prices change the catalog. The purchase and its debt always use unit_cost.
                if (filled($line['sell_price'] ?? null)) {
                    $price = round((float) $line['sell_price'], 2);
                    if (isset($updatedPrices[$variantId]) && $updatedPrices[$variantId] !== $price) {
                        throw ValidationException::withMessages(["lines.$index.sell_price" => __('Use one sell price for the same item and size.')]);
                    }
                    $updatedPrices[$variantId] = $price;
                    $retailId ??= ItemSizes::priceUnits(true)->firstWhere('level', 'retail')->id;
                    if ($item->has_variants) {
                        ItemSizes::ensureUnitPrice($item, $retailId, $price);
                        ItemVariantPrice::updateOrCreate(
                            ['item_variant_id' => $variantId, 'unit_id' => $retailId],
                            ['price' => $price]
                        );
                    } else {
                        ItemSizes::setUnitPrice($item, $retailId, $price);
                    }
                }

                $log = ItemLog::create([
                    'item_id' => $item->id,
                    'item_variant_id' => $variantId,
                    'user_id' => Auth::id(),
                    'type' => 'in',
                    'quantity' => $qty,
                    'each_price' => $cost,
                    'baht_exchange_rate' => $purchase->baht_exchange_rate,
                    'total_cost_price' => round($qty * $cost, 2),
                    'note' => mb_substr("Purchase {$purchase->purchase_number} · {$supplierName}", 0, 255),
                ]);

                // Same effect as a stock-in on the item's log page: stock up, latest cost price
                Stock::move($item->id, $variantId, $qty);
                Stock::setCost($item->id, $variantId, $cost);

                PurchaseItem::create([
                    'purchase_id' => $purchase->id,
                    'item_id' => $item->id,
                    'item_variant_id' => $variantId,
                    'quantity' => $qty,
                    'unit_cost' => $cost,
                    'item_log_id' => $log->id,
                ]);
            }

            if ($paidNow > 0) {
                Credit::addSupplierPayment($purchase, min($paidNow, $total), $paymentTypeId, $header['purchase_date'], 'Paid at purchase');
            }

            return $purchase->fresh();
        });
    }

    /**
     * Undo a purchase: take its stock back out and remove it with its payments.
     * Refused when some of that stock has already been sold.
     */
    public static function delete(Purchase $purchase): void
    {
        DB::transaction(function () use ($purchase) {
            foreach ($purchase->items()->with('item')->get() as $line) {
                $item = Item::lockForUpdate()->find($line->item_id);
                $left = $item ? Stock::available($item->id, $line->item_variant_id) : 0;
                if ($item && $left < $line->quantity) {
                    throw ValidationException::withMessages([
                        'purchase' => __(':item: only :left left in stock, so :qty cannot be taken back out.', ['item' => $item->name, 'left' => $left, 'qty' => $line->quantity]),
                    ]);
                }
            }

            foreach ($purchase->items as $line) {
                Stock::move($line->item_id, $line->item_variant_id, -(int) $line->quantity);
                if ($line->item_log_id) {
                    ItemLog::whereKey($line->item_log_id)->delete();
                }
            }

            $purchase->delete(); // lines and payments cascade
        });
    }
}
