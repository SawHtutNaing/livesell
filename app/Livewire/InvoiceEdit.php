<?php

namespace App\Livewire;

use App\Support\Permissions;
use App\Support\TenantRule;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Item;
use App\Models\Unit;
use App\Models\Delivery;
use App\Models\Shop;
use App\Models\Township;
use App\Models\PaymentType;
use Livewire\Component;
use Livewire\Attributes\Layout;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Validate;
use App\Models\Buyer;
use App\Support\Credit;
use App\Support\Stock;

#[Layout('layouts.app')]
class InvoiceEdit extends Component
{
    use \App\Livewire\Concerns\PicksVariants;

    public Invoice $invoice;

    #[Validate('required|string|max:255')]
    public string $buyer_name = '';

    #[Validate('nullable|string|max:255')]
    public string $buyer_phone = '';

    #[Validate('nullable|string|max:255')]
    public string $buyer_address = '';

    #[Validate('required|date')]
    public string $received_date;

    #[Validate('nullable|string|max:255')]
    public string $remark = '';

    public string $invoice_type;
    public float $total_price = 0;
    public float $discount = 0;
    public float $net_total = 0;

    public ?int $shop_id = null;
    public string $order_status = 'pending';
    public ?string $transition_id = null;
    public ?int $township_id = null;
    public ?int $payment_type_id = null;

    // Fields for 'sell' type
    #[Validate('nullable|integer')]
    public ?int $delivery_id = null;
    #[Validate('nullable|numeric|min:0')]
    public ?float $delivery_cost = null;
    public array $invoiceItems = [];

    // Fields for 'return' type
    public ?Invoice $originalInvoice = null;
    public array $returnItems = [];
    public float $lost_amount = 0;

    public array $buyerSearchResults = [];

    // Payment: what the customer has paid so far. An invoice that was fully paid stays
    // fully paid when its total changes, unless the paid amount is changed by hand.
    public float $paid_now = 0;
    public ?string $due_date = null;
    public bool $paidFollowsTotal = false;
    public bool $paidEdited = false;
    public float $refunded = 0;

    public function updatedBuyerPhone()
    {
        if (strlen($this->buyer_phone) > 2) {
            $this->buyerSearchResults = Buyer::where('phone', 'like', '%' . $this->buyer_phone . '%')
                ->limit(5)
                ->get()
                ->toArray();
        } else {
            $this->buyerSearchResults = [];
        }
    }

    public function selectBuyer($buyerId)
    {
        $buyer = Buyer::find($buyerId);
        if ($buyer) {
            $this->buyer_name = $buyer->name;
            $this->buyer_phone = $buyer->phone;
            $this->buyer_address = $buyer->address;
            $this->buyerSearchResults = [];
        }
    }

    public function mount(Invoice $invoice)
    {
        Permissions::authorize('invoices.edit');
        // Refunds are not edited; delete the refund and make a new one instead
        if ($invoice->invoice_type === 'return') {
            return $this->redirect(route('invoices.list'), navigate: true);
        }

        $this->invoice = $invoice->load('items.item.category', 'originalInvoice.items.item');
        $this->invoice_type = $invoice->invoice_type;

        $this->buyer_name = $invoice->buyer_name ?? '';
        $this->buyer_phone = $invoice->buyer_phone ?? '';
        $this->buyer_address = $invoice->buyer_address ?? '';
        $this->received_date = $invoice->received_date ? $invoice->received_date->format('Y-m-d') : '';
        $this->remark = $invoice->remark ?? '';
        $this->discount = $invoice->discount;
        $this->shop_id = $invoice->shop_id;
        $this->order_status = $invoice->order_status;
        $this->transition_id = $invoice->transition_id;
        $this->township_id = $invoice->township_id;
        $this->payment_type_id = $invoice->payment_type_id;

        if ($this->invoice_type === 'sell') {
            $this->delivery_id = $invoice->delivery_id;
            $this->delivery_cost = $invoice->delivery_cost;
            $this->refunded = (float) $invoice->refunds()->sum('net_total');
            $this->paid_now = (float) $invoice->paid_amount;
            $this->paidFollowsTotal = $invoice->balance() <= 0;
            $this->due_date = $invoice->due_date?->format('Y-m-d');

            foreach ($invoice->items as $invoiceItem) {
                $item = $invoiceItem->item;

                $variant = $invoiceItem->variant;
                $availableUnits = $this->unitChoices($item, $variant);

                $unitName = Unit::find($invoiceItem->unit_id)?->name ?? '';

                // Stock now plus what this line already took (it is "reserved" by this invoice)
                $availableStock = ($variant ? $variant->stock() : $item->left_stock) + Stock::pieces($invoiceItem->unit_id, $invoiceItem->quantity);

                $this->invoiceItems[] = [
                    'item_id' => $item->id,
                    'unit_id' => $invoiceItem->unit_id,
                    'unit_name' => $unitName,
                    'quantity' => $invoiceItem->quantity,
                    'price' => (float) $invoiceItem->each_price,
                    'total' => $invoiceItem->quantity * $invoiceItem->each_price,
                    'stock' => $availableStock,
                    'is_service' => (bool) $item->is_service,
                    'reference_prices' => $item->referencePrices(),
                    'search' => $item->name . ' (' . $item->code . ')',
                    'searchResults' => [],
                    'availableUnits' => $availableUnits,
                    'item_variant_id' => $invoiceItem->item_variant_id,
                    'variant_label' => $variant?->label ?? '',
                    'variants' => $this->variantChoices($item, $invoiceItem->item_variant_id),
                ];
            }
        } elseif ($this->invoice_type === 'return') {
            $this->lost_amount = $invoice->lost_amount ?? 0.00;
            $this->originalInvoice = $invoice->originalInvoice;

            if ($this->originalInvoice) {
                foreach ($this->originalInvoice->items as $originalItem) {
                    $returnedItem = $this->invoice->items->first(fn ($l) => $l->item_id === $originalItem->item_id
                        && (int) $l->item_variant_id === (int) $originalItem->item_variant_id);
                    $unitName = Unit::find($originalItem->unit_id)?->name ?? '';

                    $this->returnItems[] = [
                        'invoice_item_id' => $originalItem->id,
                        'item_variant_id' => $originalItem->item_variant_id,
                        'item_id' => $originalItem->item_id,
                        'item_name' => trim($originalItem->item->name . ' ' . ($originalItem->variant?->label ?? '')),
                        'unit_id' => $originalItem->unit_id,
                        'unit_name' => $unitName,
                        'original_quantity' => $originalItem->quantity,
                        'return_quantity' => $returnedItem ? $returnedItem->quantity : 0,
                        'price' => $originalItem->each_price,
                        'total' => ($returnedItem ? $returnedItem->quantity : 0) * $originalItem->each_price,
                    ];
                }
            }
        }

        $this->calculateTotals();
    }

    // ---- Sell invoice item handling ----

    public function addItem()
    {
        if ($this->invoice_type !== 'sell') {
            return;
        }

        $this->invoiceItems[] = [
            'item_id' => null,
            'unit_id' => null,
            'unit_name' => '',
            'quantity' => 1,
            'price' => 0,
            'total' => 0,
            'stock' => 0,
            'is_service' => false,
            'reference_prices' => ['retail' => null, 'wholesale' => null],
            'search' => '',
            'searchResults' => [],
            'availableUnits' => [],
            'item_variant_id' => null,
            'variant_label' => '',
            'variants' => [],
        ];
    }

    public function selectItem($index, $itemId)
    {
        if ($this->invoice_type !== 'sell' || !isset($this->invoiceItems[$index])) {
            return;
        }

        $item = Item::with('unitPrices.unit')->find($itemId);

        if ($item) {
            $variant = $item->has_variants ? null : $item->defaultVariant();
            $availableUnits = $this->unitChoices($item, $variant);

            $this->invoiceItems[$index]['item_variant_id'] = $variant?->id;
            $this->invoiceItems[$index]['variant_label'] = '';
            $this->invoiceItems[$index]['variants'] = $this->variantChoices($item);
            $this->invoiceItems[$index]['item_id'] = $item->id;
            $this->invoiceItems[$index]['is_service'] = (bool) $item->is_service;
            $this->invoiceItems[$index]['reference_prices'] = $item->referencePrices();
            $this->invoiceItems[$index]['unit_id'] = null;
            $this->invoiceItems[$index]['unit_name'] = '';
            $this->invoiceItems[$index]['price'] = 0;
            $this->invoiceItems[$index]['stock'] = $item->left_stock;
            $this->invoiceItems[$index]['search'] = $item->name . ' (' . $item->code . ')';
            $this->invoiceItems[$index]['searchResults'] = [];
            $this->invoiceItems[$index]['availableUnits'] = $availableUnits;
            $this->invoiceItems[$index]['total'] = 0;

            $unitId = $item->unitPrices()->orderBy('price')->value('unit_id') ?? Unit::firstOrCreate(['name' => 'Pcs'])->id;
            $this->invoiceItems[$index]['unit_id'] = (int) $unitId;
            $this->invoiceItems[$index]['unit_name'] = 'Pcs';
            $this->invoiceItems[$index]['price'] = $this->invoiceItems[$index]['reference_prices']['retail'] ?? '';
            $this->invoiceItems[$index]['total'] = 0;
            $this->calculateTotals();
        }
    }

    public function selectItemUnit($index, $unitId)
    {
        if ($this->invoice_type !== 'sell' || !isset($this->invoiceItems[$index])) {
            return;
        }

        $itemData = &$this->invoiceItems[$index];
        $unit = collect($itemData['availableUnits'])->firstWhere('unit_id', (int) $unitId);

        if ($unit) {
            $itemData['unit_id'] = $unit['unit_id'];
            $itemData['unit_name'] = $unit['unit_name'];
            $itemData['price'] = $unit['price'];

            $quantity = isset($itemData['quantity']) ? (float) $itemData['quantity'] : 0;
            $itemData['total'] = $quantity * (float) $unit['price'];
        } else {
            $itemData['unit_id'] = null;
            $itemData['unit_name'] = '';
            $itemData['price'] = 0;
            $itemData['total'] = 0;
        }

        $this->calculateTotals();
    }

    public function updatedInvoiceItems($value, $key)
    {
        if ($this->invoice_type !== 'sell') {
            return;
        }

        $parts = explode('.', $key);
        $index = (int) $parts[0];
        $field = $parts[1] ?? '';

        if (!isset($this->invoiceItems[$index])) {
            return;
        }

        $itemData = &$this->invoiceItems[$index];

        if ($field === 'search') {
            $searchTerm = trim($itemData['search'] ?? '');

            if (strlen($searchTerm) > 1) {
                $items = Item::where(function ($query) use ($searchTerm) {
                    $query->whereRaw('LOWER(name) LIKE ?', ['%' . strtolower($searchTerm) . '%'])
                        ->orWhereRaw('LOWER(code) LIKE ?', ['%' . strtolower($searchTerm) . '%']);
                })
                    ->limit(5)
                    ->get();

                $itemData['searchResults'] = $items->map(function ($item) {
                    return [
                        'id' => $item->id,
                        'name' => $item->name,
                        'code' => $item->code,
                    ];
                })->toArray();
            } else {
                $itemData['searchResults'] = [];
            }
        }

        if (in_array($field, ['quantity', 'price'], true)) {
            $quantity = isset($itemData['quantity']) ? (float) $itemData['quantity'] : 0;
            $price = isset($itemData['price']) ? (float) $itemData['price'] : 0;
            $itemData['total'] = $quantity * $price;
            $this->calculateTotals();
        }
    }

    public function removeItem($index)
    {
        if ($this->invoice_type !== 'sell') {
            return;
        }

        unset($this->invoiceItems[$index]);
        $this->invoiceItems = array_values($this->invoiceItems);
        $this->calculateTotals();
    }

    public function updatedDiscount()
    {
        $this->calculateTotals();
    }

    public function updatedLostAmount()
    {
        $this->calculateTotals();
    }

    public function updatedDeliveryCost()
    {
        $this->calculateTotals();
    }

    // ---- Return invoice item handling ----

    public function updatedReturnItems($value, $key)
    {
        if ($this->invoice_type !== 'return') {
            return;
        }

        $parts = explode('.', $key);
        $index = $parts[0];

        $itemData = &$this->returnItems[$index];

        if ((int) $itemData['return_quantity'] > (int) $itemData['original_quantity']) {
            $itemData['return_quantity'] = (int) $itemData['original_quantity'];
        }
        if ((int) $itemData['return_quantity'] < 0) {
            $itemData['return_quantity'] = 0;
        }

        $itemData['total'] = (int) $itemData['return_quantity'] * (float) $itemData['price'];
        $this->calculateTotals();
    }

    public function calculateTotals()
    {
        if ($this->invoice_type === 'sell') {
            foreach ($this->invoiceItems as &$line) {
                $line['total'] = is_numeric($line['price'] ?? null) && is_numeric($line['quantity'] ?? null)
                    ? round((float) $line['price'] * (float) $line['quantity'], 2) : 0;
            }
            unset($line);
            $this->total_price = array_sum(array_column($this->invoiceItems, 'total'));
            $this->net_total = $this->total_price - $this->discount + (float) $this->delivery_cost;
        } else {
            $this->total_price = array_sum(array_column($this->returnItems, 'total'));
            $this->net_total = $this->total_price - (float) $this->discount - (float) $this->lost_amount;
        }

        if ($this->net_total < 0) {
            $this->net_total = 0;
        }

        if ($this->invoice_type === 'sell' && $this->paidFollowsTotal && ! $this->paidEdited) {
            $this->paid_now = max(0, round($this->net_total - $this->refunded, 2));
        }
    }

    public function updatedPaidNow(): void
    {
        $this->paidEdited = true;
        $this->paid_now = max(0, min(round((float) $this->paid_now, 2), $this->net_total));
    }

    public function payInFull(): void
    {
        $this->paidEdited = false;
        $this->paidFollowsTotal = true;
        $this->calculateTotals();
    }

    public function save()
    {
        Permissions::authorize('invoices.edit');
        if ($this->invoice_type === 'sell') {
            $this->saveSellInvoice();
        } else {
            $this->saveReturnInvoice();
        }
    }

    private function saveSellInvoice()
    {
        $this->resetErrorBag();
        $this->calculateTotals();
        if (! $this->dropEmptyLines()) {
            return;
        }
        $this->validate([
            'buyer_name' => 'nullable|string|max:255',
            'buyer_phone' => 'nullable|string|max:255',
            'buyer_address' => 'nullable|string|max:255',
            'received_date' => 'required|date',
            'remark' => 'nullable|string|max:255',
            'delivery_id' => ['nullable', TenantRule::exists('deliveries')],
            'delivery_cost' => 'nullable|numeric|min:0',
            'shop_id' => ['nullable', TenantRule::exists('shops')],
            'order_status' => 'required|in:pending,completed',
            'transition_id' => 'nullable|string|max:255',
            'township_id' => ['nullable', TenantRule::exists('townships')],
            'payment_type_id' => ['nullable', TenantRule::exists('payment_types')],
            'invoiceItems' => 'required|array|min:1',
            'invoiceItems.*.item_id' => ['required', TenantRule::exists('items')],
            'invoiceItems.*.unit_id' => ['required', TenantRule::exists('units')],
            'invoiceItems.*.quantity' => 'required|integer|min:1',
            'invoiceItems.*.price' => 'required|numeric|min:0|decimal:0,2',
            'paid_now' => 'required|numeric|min:0|max:' . $this->net_total,
            'due_date' => 'nullable|date',
        ], [
            'paid_now.max' => __('Paid now cannot be more than the net total.'),
        ], $this->lineAttributes());

        // Every line points to a variant: the picked size / colour, or the item's default one
        foreach ($this->invoiceItems as $index => $formItem) {
            $item = Item::find($formItem['item_id']);
            if ($item->has_variants) {
                if (! $item->variants()->whereKey((int) ($formItem['item_variant_id'] ?? 0))->exists()) {
                    $this->addError('invoiceItems.' . $index . '.item_variant_id', __('Choose a size / colour.'));
                    return;
                }
            } else {
                $this->invoiceItems[$index]['item_variant_id'] = $item->defaultVariant()->id;
            }
        }

        // Validate stock + unit-price pair before touching the DB:
        // compare what this invoice takes of each size now with what it took before.
        $before = Stock::piecesByVariant($this->invoice->items()->get(['item_id', 'item_variant_id', 'quantity'])->toArray());
        $after = Stock::piecesByVariant($this->invoiceItems);
        foreach ($this->invoiceItems as $index => $formItem) {
            $item = Item::find($formItem['item_id']);
            $key = $item->id . ':' . (int) $formItem['item_variant_id'];
            $piecesChange = ($after[$key] ?? 0) - ($before[$key] ?? 0);
            $have = Stock::available($item->id, (int) $formItem['item_variant_id']);

            if (! $item->is_service && $piecesChange > 0 && $have < $piecesChange) {
                $this->addError('invoiceItems.' . $index . '.quantity', __('Not enough stock. Needs :need more pcs, available: :have pcs.', ['need' => $piecesChange, 'have' => $have]));
                return;
            }

        }

        DB::transaction(function () {
            $buyer = null;
            if ($this->buyer_phone) {
                $buyer = Buyer::firstOrCreate(
                    ['phone' => trim($this->buyer_phone)],
                    [
                        'name' => trim($this->buyer_name) ?: trim($this->buyer_phone),
                        'address' => $this->buyer_address,
                    ]
                );
            }

            $originalItems = $this->invoice->items()->get()->keyBy(fn ($line) => $line->item_id . ':' . (int) $line->item_variant_id);
            $paidBefore = (float) $this->invoice->paid_amount;

            $this->invoice->update([
                'buyer_name' => trim($this->buyer_name) ?: null,
                'buyer_phone' => trim($this->buyer_phone) ?: null,
                'buyer_address' => trim($this->buyer_address) ?: null,
                'received_date' => $this->received_date,
                'remark' => $this->remark,
                'total_price' => $this->total_price,
                'discount' => $this->discount,
                'net_total' => $this->net_total,
                'delivery_id' => $this->delivery_id,
                'delivery_cost' => $this->delivery_cost,
                'shop_id' => $this->shop_id,
                'order_status' => $this->order_status,
                'transition_id' => $this->transition_id,
                'township_id' => $this->township_id,
                'payment_type_id' => $this->payment_type_id,
                'buyer_id' => $buyer?->id ?? $this->invoice->buyer_id,
                'due_date' => $this->due_date ?: null,
            ]);

            // A change to the paid amount is kept as a payment line, so payments always add up
            $change = round($this->paid_now - $paidBefore, 2);
            if (abs($change) >= 0.01) {
                Credit::addInvoicePayment($this->invoice, $change, $this->payment_type_id, now()->toDateString(), 'Changed when the invoice was edited', $buyer?->id);
            }

            $newKeys = [];
            foreach ($this->invoiceItems as $itemData) {
                $variantId = (int) $itemData['item_variant_id'];
                $key = $itemData['item_id'] . ':' . $variantId;
                $newKeys[] = $key;
                $item = Item::find($itemData['item_id']);
                $originalItem = $originalItems->get($key);

                // Stock moves by the change in quantity of this size
                $piecesChange = Stock::pieces(null, $itemData['quantity']) - ($originalItem ? Stock::pieces(null, $originalItem->quantity) : 0);
                Stock::move($item->id, $variantId, -$piecesChange);

                $this->invoice->items()->updateOrCreate(
                    ['item_id' => $itemData['item_id'], 'item_variant_id' => $variantId],
                    [
                        'quantity' => $itemData['quantity'],
                        'each_price' => $itemData['price'],
                        'unit_id' => $itemData['unit_id'],
                        // keep the cost from the day it was sold; a newly added line takes today's cost
                        'unit_cost' => $item->is_service ? 0 : ($originalItem?->unit_cost ?? (\App\Models\ItemVariant::find($variantId)?->cost() ?? $item->each_price)),
                    ]
                );
            }

            $removedItems = $originalItems->reject(fn ($line, $key) => in_array($key, $newKeys, true));
            foreach ($removedItems as $removedItem) {
                Stock::move($removedItem->item_id, $removedItem->item_variant_id, (int) $removedItem->quantity);
                $removedItem->delete();
            }
        });

        session()->flash('swal', [
            'icon' => 'success',
            'title' => __('Sale updated successfully!'),
        ]);
        return redirect()->route('invoices.list');
    }

    private function saveReturnInvoice()
    {
        $this->validate([
            'discount' => 'required|numeric|min:0',
            'lost_amount' => 'required|numeric|min:0',
            'returnItems.*.return_quantity' => 'required|integer|min:0',
        ]);

        DB::transaction(function () {
            $originalReturnItems = $this->invoice->items()->get()->keyBy(fn ($l) => $l->item_id . ':' . (int) $l->item_variant_id);

            $this->invoice->update([
                'remark' => $this->remark,
                'total_price' => $this->total_price,
                'discount' => $this->discount,
                'lost_amount' => $this->lost_amount,
                'net_total' => $this->net_total,
            ]);

            $soldLines = $this->originalInvoice?->items()->get()->keyBy('id') ?? collect();

            foreach ($this->returnItems as $itemData) {
                $item = Item::find($itemData['item_id']);
                $originalReturnItem = $originalReturnItems->get($itemData['item_id'] . ':' . (int) ($itemData['item_variant_id'] ?? 0));
                $returnedBefore = $originalReturnItem ? Stock::pieces($originalReturnItem->unit_id, $originalReturnItem->quantity) : 0;

                if ($itemData['return_quantity'] > 0) {
                    // Stock is in pieces: returning 1 ဒါဇင် puts 12 back
                    $piecesChange = Stock::pieces((int) $itemData['unit_id'], $itemData['return_quantity']) - $returnedBefore;
                    Stock::move((int) $itemData['item_id'], $itemData['item_variant_id'] ?? $originalReturnItem?->item_variant_id, $piecesChange);

                    $this->invoice->items()->updateOrCreate(
                        ['item_id' => $itemData['item_id'], 'item_variant_id' => $itemData['item_variant_id'] ?? null],
                        [
                            'quantity' => $itemData['return_quantity'],
                            'each_price' => $itemData['price'],
                            'unit_id' => $itemData['unit_id'],
                            'unit_cost' => $soldLines->get($itemData['invoice_item_id'] ?? 0)?->unit_cost ?? $item?->each_price,
                        ]
                    );
                } else {
                    // Nothing returned any more: take back out what this return had put in
                    if ($returnedBefore > 0) {
                        Stock::move((int) $itemData['item_id'], $originalReturnItem?->item_variant_id, -$returnedBefore);
                    }
                    $this->invoice->items()->where('item_id', $itemData['item_id'])->where('item_variant_id', $itemData['item_variant_id'] ?? null)->delete();
                }
            }
        });

        session()->flash('swal', [
            'icon' => 'success',
            'title' => __('Refund updated successfully!'),
        ]);
        return redirect()->route('invoices.list');
    }

    public function render()
    {
        $deliveries = Delivery::all();
        $shops = Shop::all();
        $townships = Township::all();
        return view('livewire.invoice-edit', [
            'paymentTypes' => PaymentType::orderBy('id')->get(),
            'deliveries' => $deliveries,
            'shops' => $shops,
            'townships' => $townships,
        ]);
    }
}
