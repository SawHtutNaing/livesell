<?php

namespace App\Support;

use App\Models\Buyer;
use App\Models\Invoice;
use App\Models\Item;
use App\Models\ItemLog;
use App\Models\ItemUnit;
use App\Models\Tenant;
use App\Models\Unit;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Book shop edition: books are items with an author, language and level, sold one copy at a time.
 */
class Bookshop
{
    public const LANGUAGES = ['English', 'Japanese', 'Myanmar', 'Chinese', 'Korean'];

    /** JLPT for Japanese, CEFR for English learning books */
    public const LEVELS = ['N5', 'N4', 'N3', 'N2', 'N1', 'A1', 'A2', 'B1', 'B2', 'C1', 'C2'];

    /** The shop the public book search shows (this edition runs one shop). */
    public static function tenantId(): ?int
    {
        $configured = (int) config('bookshop.tenant_id');

        return $configured ?: Tenant::query()->where('status', 'active')->orderBy('id')->value('id');
    }

    /** Books are sold by the copy. */
    public static function copyUnit(): Unit
    {
        return Unit::firstOrCreate(['name' => 'Copy']);
    }

    /** Selling price of one copy. */
    public static function price(Item $item): float
    {
        return (float) (ItemUnit::where('item_id', $item->id)->where('unit_id', static::copyUnit()->id)->value('price')
            ?? ItemUnit::where('item_id', $item->id)->orderBy('price')->value('price')
            ?? 0);
    }

    /**
     * Add a book: its copy price and opening stock (written to the stock log).
     *
     * @param  array<string, mixed>  $data  title, author, publisher, language, level, published_year, shelf,
     *                                      category_id, barcode, code, cost, price, stock, low_stock_alert
     */
    public static function createBook(array $data): Item
    {
        return DB::transaction(function () use ($data) {
            $stock = max(0, (int) ($data['stock'] ?? 0));
            $cost = round((float) ($data['cost'] ?? 0), 2);

            $item = Item::create([
                'name' => trim($data['title']),
                'author' => $data['author'] ?? null,
                'publisher' => $data['publisher'] ?? null,
                'language' => $data['language'] ?? null,
                'level' => $data['level'] ?? null,
                'published_year' => $data['published_year'] ?? null,
                'shelf' => $data['shelf'] ?? null,
                'category_id' => $data['category_id'] ?? null,
                'code' => $data['code'] ?? null ?: static::nextCode(),
                'barcode' => $data['barcode'] ?? null ?: null,
                'input_date' => now()->toDateString(),
                'quantity' => $stock,
                'left_stock' => $stock,
                'each_price' => $cost,
                'total_cost_price' => round($cost * $stock, 2),
                'low_stock_alert' => $data['low_stock_alert'] ?? null,
            ]);

            ItemUnit::create(['item_id' => $item->id, 'unit_id' => static::copyUnit()->id, 'price' => round((float) $data['price'], 2)]);

            if (! $item->barcode) {
                $item->update(['barcode' => Barcodes::generate($item)]);
            }

            if ($stock > 0) {
                ItemLog::create([
                    'item_id' => $item->id,
                    'item_variant_id' => $item->defaultVariant()->id,
                    'user_id' => Auth::id(),
                    'type' => 'in',
                    'quantity' => $stock,
                    'each_price' => $cost,
                    'total_cost_price' => round($cost * $stock, 2),
                    'note' => __('Opening stock'),
                ]);
            }

            return $item;
        });
    }

    /** BK-0001, BK-0002 … */
    public static function nextCode(): string
    {
        $n = (int) Item::query()->where('code', 'like', 'BK-%')->count() + 1;
        do {
            $code = 'BK-' . str_pad((string) $n++, 4, '0', STR_PAD_LEFT);
        } while (Item::where('code', $code)->exists());

        return $code;
    }

    /**
     * A counter sale: the cart's books, an optional customer, discount and the money received.
     * What is not paid is owed (Receivables), like a credit sale.
     *
     * @param  array<int, array{item_id:int, quantity:int, price:float}>  $cart
     * @param  array{name?:?string, phone?:?string, discount?:float, paid?:float, payment_type_id?:?int, remark?:?string}  $sale
     */
    public static function sell(array $cart, array $sale): Invoice
    {
        if ($cart === []) {
            throw ValidationException::withMessages(['cart' => __('Add at least one book.')]);
        }

        return DB::transaction(function () use ($cart, $sale) {
            $unitId = static::copyUnit()->id;
            $lines = [];
            $total = 0;
            foreach ($cart as $i => $row) {
                $item = Item::lockForUpdate()->find($row['item_id']);
                $qty = (int) $row['quantity'];
                if (! $item || $qty < 1) {
                    throw ValidationException::withMessages(["cart.$i.quantity" => __('Check the quantity.')]);
                }
                if ($item->left_stock < $qty) {
                    throw ValidationException::withMessages(["cart.$i.quantity" => __('Only :n pcs of :item in stock.', ['n' => $item->left_stock, 'item' => $item->name])]);
                }
                $price = round((float) $row['price'], 2);
                $lines[] = [$item, $qty, $price];
                $total += $qty * $price;
            }

            $discount = min(max(0, round((float) ($sale['discount'] ?? 0), 2)), $total);
            $net = round($total - $discount, 2);
            $paid = min(max(0, round((float) ($sale['paid'] ?? $net), 2)), $net);

            $phone = trim((string) ($sale['phone'] ?? ''));
            $name = trim((string) ($sale['name'] ?? '')) ?: __('Walk-in customer');
            $buyer = $phone !== '' ? Buyer::firstOrCreate(['phone' => $phone], ['name' => $name]) : null;

            $invoice = Invoice::create([
                'invoice_type' => 'sell',
                'buyer_name' => $buyer?->name ?? $name,
                'buyer_phone' => $phone ?: '-',
                'buyer_id' => $buyer?->id,
                'received_date' => now()->toDateString(),
                'seller_id' => Auth::id(),
                'total_price' => round($total, 2),
                'discount' => $discount,
                'net_total' => $net,
                'remark' => $sale['remark'] ?? null,
                'order_status' => 'completed',
                'payment_type_id' => $sale['payment_type_id'] ?? null,
                'paid_amount' => 0,
            ]);
            $invoice->update(['invoice_number' => 'BK' . str_pad((string) $invoice->id, 6, '0', STR_PAD_LEFT)]);

            foreach ($lines as [$item, $qty, $price]) {
                $invoice->items()->create([
                    'item_id' => $item->id,
                    'item_variant_id' => $item->defaultVariant()->id,
                    'unit_id' => $unitId,
                    'quantity' => $qty,
                    'each_price' => $price,
                    'unit_cost' => $item->each_price,
                ]);
                Stock::move($item->id, null, -$qty);
            }

            if ($paid > 0) {
                Credit::addInvoicePayment($invoice, $paid, $sale['payment_type_id'] ?? null, now()->toDateString(), null, $buyer?->id);
            }

            return $invoice->fresh(['items.item', 'paymentType', 'seller']);
        });
    }
}
