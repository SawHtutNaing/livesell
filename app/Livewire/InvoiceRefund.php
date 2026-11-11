<?php

namespace App\Livewire;

use App\Support\Permissions;
use App\Support\Stock;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Item;
use App\Models\PaymentType;
use App\Support\TenantRule;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Refund all or part of a sell invoice.
 *
 * A refund is stored as an invoice with invoice_type 'return' that points to the
 * original invoice (original_invoice_id). Its items are the quantities given back,
 * and net_total is the money returned to the customer.
 */
#[Layout('layouts.app')]
class InvoiceRefund extends Component
{
    public Invoice $invoice;

    /** @var array<int, array{invoice_item_id:int, item_id:int, unit_id:int, name:string, unit:string, price:float, sold:int, refunded:int, quantity:int}> */
    public array $lines = [];

    public string $refund_date = '';
    public ?int $payment_type_id = null;
    public string $reason = '';
    public bool $restock = true;

    // Money: refund_amount defaults to the value of the returned items, but can be changed
    public float $refund_amount = 0;
    public bool $amountEdited = false;

    public function mount(Invoice $invoice): void
    {
        Permissions::authorize('invoices.create');
        abort_unless($invoice->invoice_type === 'sell', 404);

        $this->invoice = $invoice->load('items.item', 'items.unit', 'items.variant');
        $this->refund_date = now()->toDateString();
        $this->payment_type_id = $invoice->payment_type_id;

        $alreadyRefunded = $this->refundedQuantities();

        foreach ($invoice->items as $line) {
            $key = $line->item_id . '-' . (int) $line->item_variant_id . '-' . $line->unit_id;
            $refunded = min((int) ($alreadyRefunded[$key] ?? 0), (int) $line->quantity);
            $alreadyRefunded[$key] = ($alreadyRefunded[$key] ?? 0) - $refunded;

            $this->lines[] = [
                'invoice_item_id' => $line->id,
                'item_id' => $line->item_id,
                'item_variant_id' => $line->item_variant_id,
                'unit_id' => $line->unit_id,
                'name' => trim(($line->item->name ?? '—') . ' ' . ($line->variant?->label ?? '')),
                'unit' => $line->unit->name ?? '',
                'price' => (float) $line->each_price,
                'unit_cost' => $line->unit_cost,
                'sold' => (int) $line->quantity,
                'refunded' => $refunded,
                'quantity' => 0,
            ];
        }
    }

    /**
     * Quantities already refunded on earlier refunds of this invoice, keyed "item-unit".
     */
    private function refundedQuantities(): array
    {
        return InvoiceItem::query()
            ->whereIn('invoice_id', $this->invoice->refunds()->pluck('id'))
            ->get()
            ->groupBy(fn ($line) => $line->item_id . '-' . (int) $line->item_variant_id . '-' . $line->unit_id)
            ->map(fn ($lines) => $lines->sum('quantity'))
            ->all();
    }

    public function alreadyRefundedAmount(): float
    {
        return (float) $this->invoice->refunds()->sum('net_total');
    }

    public function maxRefundAmount(): float
    {
        return max(0, (float) $this->invoice->net_total - $this->alreadyRefundedAmount());
    }

    public function itemsValue(): float
    {
        return collect($this->lines)->sum(fn ($l) => (int) $l['quantity'] * (float) $l['price']);
    }

    public function updatedLines($value, $key): void
    {
        [$index] = explode('.', $key);
        $line = &$this->lines[$index];
        $line['quantity'] = max(0, min((int) $line['quantity'], $line['sold'] - $line['refunded']));

        if (! $this->amountEdited) {
            $this->refund_amount = min($this->itemsValue(), $this->maxRefundAmount());
        }
    }

    public function updatedRefundAmount(): void
    {
        $this->amountEdited = true;
    }

    public function refundAll(): void
    {
        foreach ($this->lines as $i => $line) {
            $this->lines[$i]['quantity'] = $line['sold'] - $line['refunded'];
        }
        $this->amountEdited = false;
        $this->refund_amount = $this->maxRefundAmount();
    }

    public function save()
    {
        Permissions::authorize('invoices.create');
        $this->validate([
            'refund_date' => 'required|date',
            'payment_type_id' => ['nullable', TenantRule::exists('payment_types')],
            'reason' => 'nullable|string|max:255',
            'refund_amount' => 'required|numeric|min:0|max:' . $this->maxRefundAmount(),
        ], [
            'refund_amount.max' => 'The refund cannot be more than what is left on this invoice (' . number_format($this->maxRefundAmount()) . ').',
        ]);

        $returned = array_values(array_filter($this->lines, fn ($l) => (int) $l['quantity'] > 0));

        if ($returned === [] && (float) $this->refund_amount <= 0) {
            $this->addError('lines', __('Enter the quantity returned for at least one item, or a refund amount.'));
            return;
        }

        $refund = DB::transaction(function () use ($returned) {
            $itemsValue = $this->itemsValue();

            $refund = Invoice::create([
                'invoice_type' => 'return',
                'original_invoice_id' => $this->invoice->id,
                'buyer_name' => $this->invoice->buyer_name,
                'buyer_phone' => $this->invoice->buyer_phone,
                'buyer_address' => $this->invoice->buyer_address,
                'seller_id' => $this->invoice->seller_id,
                'receiver_id' => Auth::id(),
                'received_date' => $this->refund_date,
                'remark' => $this->reason ?: null,
                'total_price' => $itemsValue,
                'discount' => 0,
                // Part of the returned items' value the shop keeps (e.g. damaged goods)
                'lost_amount' => max(0, $itemsValue - (float) $this->refund_amount),
                'net_total' => $this->refund_amount,
                'shop_id' => $this->invoice->shop_id,
                'township_id' => $this->invoice->township_id,
                'payment_type_id' => $this->payment_type_id,
                'order_status' => 'completed',
                'restocked' => $this->restock && $returned !== [],
            ]);
            $refund->update(['invoice_number' => 'RF' . str_pad($refund->id, 6, '0', STR_PAD_LEFT)]);

            foreach ($returned as $line) {
                $refund->items()->create([
                    'item_id' => $line['item_id'],
                    'item_variant_id' => $line['item_variant_id'] ?? null,
                    'unit_id' => $line['unit_id'],
                    'quantity' => (int) $line['quantity'],
                    'each_price' => $line['price'],
                    'unit_cost' => $line['unit_cost'] ?? Item::whereKey($line['item_id'])->value('each_price'),
                ]);

                if ($this->restock) {
                    // Back on the shelf: the same size / colour that was sold
                    Stock::move((int) $line['item_id'], $line['item_variant_id'] ?? null, (int) $line['quantity']);
                }
            }

            return $refund;
        });

        session()->flash('swal', [
            'icon' => 'success',
            'title' => __('Refund :number saved.', ['number' => $refund->invoice_number]),
        ]);

        return $this->redirect(route('invoices.list'), navigate: true);
    }

    public function render()
    {
        return view('livewire.invoice-refund', [
            'paymentTypes' => PaymentType::orderBy('id')->get(),
            'previousRefunds' => $this->invoice->refunds()->latest('id')->get(),
        ]);
    }
}
