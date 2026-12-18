<?php

namespace App\Livewire;

use App\Support\Permissions;
use App\Support\TenantRule;
use App\Models\Item;
use App\Models\Unit;
use App\Models\Invoice;
use App\Models\PaymentType;
use Livewire\Component;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use App\Models\Buyer;
use App\Models\Setting;
use App\Support\Credit;
use App\Support\Stock;
use App\Support\LoyaltyPoints;

#[Layout('layouts.app')]
class InvoiceCreate extends Component
{
    use \App\Livewire\Concerns\PicksVariants;

    // Invoice header
    public bool $walk_in = true;
    public array $payments = [];
    public string $received_date = '';
    public string $buyer_name = '';
    public string $buyer_phone = '';
    public string $buyer_address = '';
    public float $discount = 0;
    public string $remark = '';
    public ?int $shop_id = null;
    public string $order_status = 'completed';
    public ?string $transition_id = null;
    public ?int $township_id = null;
    public ?int $payment_type_id = null;
    public array $buyerSearchResults = [];
    public string $buyerSearchField = '';

    // Loyalty points of the customer found by phone (null = new customer)
    public ?int $buyer_id = null;
    public ?int $buyer_points = null;
    public int $points_earned = 0;
    public int $points_used = 0;
    public bool $pointsEdited = false; // stop suggesting once the user types a number

    // Payment: what the customer pays now. Less than the total = credit sale (receivable).
    public float $paid_now = 0;
    public bool $paidEdited = false; // stop following the total once the user types a number
    public ?string $due_date = null;

    // Barcode scanner input (scanners type the code and press Enter)
    public string $scanCode = '';

    // Delivery fields
    public ?int $delivery_id = null;
    public ?float $delivery_cost = 0;

    // Invoice items
    public array $invoiceItems = [];

    // Totals
    public float $total_price = 0;
    public float $net_total = 0;

    public function mount()
    {
        Permissions::authorize('invoices.create');
        $this->addItem();
        $this->delivery_cost = 0;
        $this->discount = 0;
        $this->received_date = now()->format('Y-m-d');
        $this->payment_type_id = PaymentType::orderBy('id')->value('id');
        $this->addPayment();
    }

    public function updatedWalkIn(): void
    {
        if ($this->walk_in) {
            $this->reset(['buyer_name', 'buyer_phone', 'buyer_address', 'buyer_id', 'buyer_points', 'buyerSearchResults', 'buyerSearchField', 'points_earned', 'points_used', 'pointsEdited']);
        }
        $this->resetValidation();
    }

    public function addPayment(): void
    {
        if (count($this->payments) >= 20) {
            return;
        }
        $this->payments[] = [
            'key' => (string) \Illuminate\Support\Str::uuid(),
            'payment_type_id' => PaymentType::orderBy('id')->value('id'),
            'amount' => max(0, round($this->net_total - $this->paymentTotal(), 2)),
        ];
        if (count($this->payments) > 1) {
            $this->paidEdited = true;
        }
        $this->paid_now = $this->paymentTotal();
    }

    public function removePayment(int $index): void
    {
        if (count($this->payments) <= 1) {
            return;
        }
        unset($this->payments[$index]);
        $this->payments = array_values($this->payments);
        $this->updatedPayments();
    }

    private function paymentTotal(): float
    {
        return round(array_sum(array_map(fn ($row) => is_numeric($row['amount'] ?? null) ? (float) $row['amount'] : 0, $this->payments)), 2);
    }

    public function updatedPayments($value = null, ?string $key = null): void
    {
        if ($key === null || str_ends_with($key, '.amount')) {
            $this->paidEdited = true;
        }
        $this->paid_now = $this->paymentTotal();
        $this->resetValidation(['payments', 'paid_now']);
    }

    public function updatedBuyerPhone()
    {
        if ($this->walk_in) {
            return;
        }
        $this->findBuyerByPhone();

        $this->searchBuyers('phone', $this->buyer_phone);
    }

    public function updatedBuyerName(): void
    {
        if (! $this->walk_in) {
            $this->searchBuyers('name', $this->buyer_name);
        }
    }

    private function searchBuyers(string $field, string $value): void
    {
        $this->buyerSearchField = $field;
        $term = trim($value);
        $this->buyerSearchResults = mb_strlen($term) >= ($field === 'name' ? 2 : 3)
            ? Buyer::where($field, 'like', '%' . $term . '%')->orderBy('name')->orderBy('id')
                ->limit(5)->get(['id', 'name', 'phone'])->toArray()
            : [];
    }

    public function selectBuyer($buyerId)
    {
        if ($this->walk_in) {
            return;
        }
        $buyer = Buyer::find($buyerId);
        if ($buyer) {
            $this->buyer_name = $buyer->name ?? '';
            $this->buyer_phone = $buyer->phone ?? '';
            $this->buyer_address = $buyer->address ?? '';
            $this->buyerSearchResults = [];
            $this->buyerSearchField = '';
            $this->findBuyerByPhone();
        }
    }

    /**
     * Customer with exactly this phone number, for their points balance.
     */
    private function findBuyerByPhone(): void
    {
        $buyer = trim($this->buyer_phone) !== '' ? Buyer::where('phone', trim($this->buyer_phone))->first() : null;

        $this->buyer_id = $buyer?->id;
        $this->buyer_points = $buyer?->points;
        $this->points_used = min($this->points_used, (int) $this->buyer_points);
    }

    public function updatedPointsEarned(): void
    {
        $this->pointsEdited = true;
        $this->points_earned = max(0, (int) $this->points_earned);
    }

    public function updatedPointsUsed(): void
    {
        $this->points_used = max(0, min((int) $this->points_used, (int) $this->buyer_points));
    }

    private function suggestPoints(): void
    {
        if (! LoyaltyPoints::enabled() || $this->walk_in) {
            $this->points_earned = $this->points_used = 0;
            return;
        }
        if (! $this->pointsEdited) {
            $this->points_earned = LoyaltyPoints::suggest($this->net_total, Setting::query()->value('points_per_amount'));
        }
    }

    public function render()
    {
        return view('livewire.invoice-create', [
            'paymentTypes' => PaymentType::orderBy('id')->get(),
            'loyaltyEnabled' => LoyaltyPoints::enabled(),
        ]);
    }

    public function addItem()
    {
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

    public function removeItem($index)
    {
        unset($this->invoiceItems[$index]);
        $this->invoiceItems = array_values($this->invoiceItems);
        $this->calculateTotals();
    }

    public function selectItem($index, $itemId, $variantId = null)
    {
        $item = Item::with('unitPrices.unit')->find($itemId);

        if ($item) {
            // Items with sizes / colours: the seller picks one (a scanned size barcode picks it already)
            $variant = $item->has_variants
                ? ($variantId ? $item->variants()->find($variantId) : null)
                : $item->defaultVariant();
            $availableUnits = $this->unitChoices($item, $variant);

            $this->invoiceItems[$index]['item_variant_id'] = $variant?->id;
            $this->invoiceItems[$index]['variant_label'] = $variant?->label ?? '';
            $this->invoiceItems[$index]['variants'] = $this->variantChoices($item);
            $this->invoiceItems[$index]['item_id'] = $item->id;
            $this->invoiceItems[$index]['is_service'] = (bool) $item->is_service;
            $this->invoiceItems[$index]['reference_prices'] = $item->referencePrices();
            $this->invoiceItems[$index]['unit_id'] = null;
            $this->invoiceItems[$index]['unit_name'] = '';
            $this->invoiceItems[$index]['price'] = 0;
            $this->invoiceItems[$index]['stock'] = $variant ? $variant->stock() : $item->left_stock;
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
        if (!isset($this->invoiceItems[$index])) {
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
        $parts = explode('.', $key);
        $index = (int) $parts[0];
        $field = $parts[1] ?? '';

        if (!isset($this->invoiceItems[$index])) {
            return;
        }

        $itemData = &$this->invoiceItems[$index];

        // Search for items
        if ($field === 'search') {
            $searchTerm = trim($itemData['search'] ?? '');

            if (strlen($searchTerm) > 1) {
                $items = Item::where(function ($query) use ($searchTerm) {
                    $query->where('name', 'like', '%' . $searchTerm . '%')
                        ->orWhere('code', 'like', '%' . $searchTerm . '%')
                        ->orWhere('barcode', $searchTerm)
                        ->orWhereHas('variants', fn ($v) => $v->where('barcode', $searchTerm));
                })
                    ->where(fn ($stock) => $stock->where('left_stock', '>', 0)->orWhere('is_service', true))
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

        // Recalculate total when quantity changes (price only changes via selectItemUnit)
        if (in_array($field, ['quantity', 'price'], true)) {
            $quantity = isset($itemData['quantity']) ? (float) $itemData['quantity'] : 0;
            $price = isset($itemData['price']) ? (float) $itemData['price'] : 0;
            $itemData['total'] = $quantity * $price;
            $this->calculateTotals();
        }
    }

    public function updatedDiscount()
    {
        $this->calculateTotals();
    }

    public function updatedDeliveryCost()
    {
        $this->calculateTotals();
    }

    public function calculateTotals()
    {
        foreach ($this->invoiceItems as &$line) {
            $line['total'] = is_numeric($line['price'] ?? null) && is_numeric($line['quantity'] ?? null)
                ? round((float) $line['price'] * (float) $line['quantity'], 2) : 0;
        }
        unset($line);
        $this->total_price = array_sum(array_column($this->invoiceItems, 'total'));
        $this->net_total = round($this->total_price, 2);
        $this->suggestPoints();

        if (! $this->paidEdited) {
            $this->paid_now = max(0, round($this->net_total, 2));
            if (count($this->payments) === 1) {
                $this->payments[0]['amount'] = $this->paid_now;
            }
        }
    }

    public function updatedPaidNow(): void
    {
        $this->paidEdited = true;
        $this->paid_now = round((float) $this->paid_now, 2);
        if (count($this->payments) === 1) {
            $this->payments[0]['amount'] = $this->paid_now;
        }
    }

    public function payInFull(): void
    {
        $this->paidEdited = count($this->payments) > 1;
        if ($this->payments) {
            $last = array_key_last($this->payments);
            $other = $this->paymentTotal() - (float) ($this->payments[$last]['amount'] ?? 0);
            $this->payments[$last]['amount'] = max(0, round($this->net_total - $other, 2));
        }
        $this->paid_now = $this->paymentTotal();
    }

    /**
     * Add the scanned item (barcode or shop code) in its smallest unit, or one more of it.
     */
    public function scan(): void
    {
        $code = trim($this->scanCode);
        $this->scanCode = '';
        $this->resetErrorBag('scanCode');

        if ($code === '') {
            return;
        }

        $scanned = Item::findVariantByScan($code);
        $item = $scanned?->item;
        if (! $item) {
            $this->addError('scanCode', __('No item with barcode or code ":code".', ['code' => $code]));
            return;
        }
        // A size / colour barcode picks that one; the item's own code leaves the choice to the seller
        $variantId = $item->has_variants ? ($scanned->is_default ? null : $scanned->id) : $scanned->id;
        $available = $variantId ? Stock::available($item->id, $variantId) : (int) $item->left_stock;

        $unitId = $item->unitPrices()->orderBy('price')->value('unit_id') ?? Unit::firstOrCreate(['name' => 'Pcs'])->id;

        // Same item and unit already on the invoice: one more
        foreach ($this->invoiceItems as $i => $line) {
            if ((int) $line['item_id'] === $item->id && (int) $line['unit_id'] === (int) $unitId
                && (int) ($line['item_variant_id'] ?? 0) === (int) $variantId && $variantId) {
                // Everything of this size already on the invoice, plus one more
                $lines = $this->invoiceItems;
                $lines[$i]['quantity'] = (int) $line['quantity'] + 1;
                if (! $item->is_service && (Stock::piecesByVariant($lines)[$item->id . ':' . $variantId] ?? 0) > $available) {
                    $this->addError('scanCode', __('Only :n pcs of :item in stock.', ['n' => $available, 'item' => trim($item->name . ' ' . $scanned->label)]));
                    return;
                }
                $this->invoiceItems[$i]['quantity'] = (int) $line['quantity'] + 1;
                $this->invoiceItems[$i]['total'] = $this->invoiceItems[$i]['quantity'] * (float) $line['price'];
                $this->calculateTotals();
                $this->dispatch('scanned');
                return;
            }
        }

        $alreadyOnInvoice = $variantId
            ? (Stock::piecesByVariant($this->invoiceItems)[$item->id . ':' . $variantId] ?? 0)
            : (Stock::piecesByItem($this->invoiceItems)[$item->id] ?? 0);
        if (! $item->is_service && $available < $alreadyOnInvoice + 1) {
            $this->addError('scanCode', $available < 1
                ? __(':item is out of stock.', ['item' => trim($item->name . ' ' . ($variantId ? $scanned->label : ''))])
                : __('Only :n pcs of :item in stock.', ['n' => $available, 'item' => $item->name]));
            return;
        }

        // Fill the empty line if there is one, otherwise add a line
        $index = collect($this->invoiceItems)->search(fn ($line) => empty($line['item_id']));
        if ($index === false) {
            $this->addItem();
            $index = count($this->invoiceItems) - 1;
        }

        $this->selectItem($index, $item->id, $variantId);
        $this->invoiceItems[$index]['quantity'] = 1;
        $this->calculateTotals();
        $this->dispatch('scanned');
    }

    public function save()
    {
        Permissions::authorize('invoices.create');
        $this->resetErrorBag();
        $this->discount = 0;
        $this->delivery_cost = 0;
        $this->delivery_id = $this->shop_id = $this->township_id = null;
        $this->transition_id = null;
        $this->order_status = 'completed';
        if ($this->walk_in) {
            $this->reset(['buyer_name', 'buyer_phone', 'buyer_address', 'buyer_id', 'buyer_points']);
        }
        if (! LoyaltyPoints::enabled() || $this->walk_in) {
            $this->points_earned = $this->points_used = 0;
        }
        if (! $this->dropEmptyLines()) {
            return;
        }
        $this->calculateTotals();
        $this->paid_now = $this->paymentTotal();
        $this->validate([
            'walk_in' => 'boolean',
            'buyer_name' => 'nullable|string|max:255',
            'buyer_phone' => 'nullable|string|max:20',
            'buyer_address' => 'nullable|string',
            'received_date' => 'required|date',
            'discount' => 'required|numeric|min:0',
            'delivery_id' => ['nullable', TenantRule::exists('deliveries')],
            'delivery_cost' => 'nullable|numeric|min:0',
            'shop_id' => ['nullable', TenantRule::exists('shops')],
            'order_status' => 'required|in:pending,completed',
            'transition_id' => 'nullable|string|max:255',
            'township_id' => ['nullable', TenantRule::exists('townships')],
            'payment_type_id' => ['nullable', TenantRule::exists('payment_types')],
            'payments' => 'required|array|min:1|max:20',
            'payments.*.payment_type_id' => ['nullable', TenantRule::exists('payment_types')],
            'payments.*.amount' => 'required|numeric|min:0|decimal:0,2',
            'invoiceItems' => 'required|array|min:1',
            'invoiceItems.*.item_id' => ['required', TenantRule::exists('items')],
            'invoiceItems.*.unit_id' => ['required', TenantRule::exists('units')],
            'invoiceItems.*.quantity' => 'required|numeric|min:1',
            'invoiceItems.*.price' => 'required|numeric|min:0|decimal:0,2',
            'points_earned' => 'required|integer|min:0',
            'points_used' => 'required|integer|min:0',
            'paid_now' => 'required|numeric|min:0|max:' . round($this->net_total, 2),
            'due_date' => 'nullable|date',
        ], [
            'paid_now.max' => __('Paid now cannot be more than the net total.'),
        ], $this->lineAttributes());

        // Stock + unit-price validation. Stock is in pieces, so a dozen needs 12
        // and the same item on several lines is added up.
        $needed = Stock::piecesByItem($this->invoiceItems);
        $neededPerSize = Stock::piecesByVariant($this->invoiceItems);
        foreach ($this->invoiceItems as $index => $formItem) {
            $item = Item::find($formItem['item_id']);

            if ($item?->is_service) {
                continue;
            }

            // Items with sizes / colours: one must be picked, and its own stock counts
            if ($item && $item->has_variants) {
                $variantId = (int) ($formItem['item_variant_id'] ?? 0);
                if (! $variantId || ! $item->variants()->whereKey($variantId)->exists()) {
                    $this->addError('invoiceItems.' . $index . '.item_variant_id', __('Choose a size / colour.'));
                    return;
                }
                $have = Stock::available($item->id, $variantId);
                $need = $neededPerSize[$item->id . ':' . $variantId] ?? 0;
                if ($have < $need) {
                    $this->addError('invoiceItems.' . $index . '.quantity', __('Not enough stock. Needed: :need pcs, available: :have pcs.', ['need' => $need, 'have' => $have]));
                    return;
                }
            } elseif (!$item || $item->left_stock < ($needed[$item->id] ?? 0)) {
                $this->addError('invoiceItems.' . $index . '.quantity', __('Not enough stock. Needed: :need pcs, available: :have pcs.', ['need' => $needed[$formItem['item_id']] ?? 0, 'have' => $item ? $item->left_stock : 0]));
                return;
            }

        }

        DB::transaction(function () {
            $buyer = null;
            if (! $this->walk_in && trim($this->buyer_phone) !== '') {
                $buyer = Buyer::firstOrCreate(
                    ['phone' => trim($this->buyer_phone)],
                    [
                        'name' => trim($this->buyer_name) ?: trim($this->buyer_phone),
                        'address' => $this->buyer_address,
                    ]
                );
            }

            $invoice = Invoice::create([
                'invoice_type' => 'sell',
                'buyer_name' => trim($this->buyer_name) ?: null,
                'buyer_phone' => trim($this->buyer_phone) ?: null,
                'buyer_address' => trim($this->buyer_address) ?: null,
                'received_date' => $this->received_date,
                'seller_id' => Auth::id(),
                'total_price' => $this->total_price,
                'discount' => $this->discount,
                'net_total' => $this->net_total,
                'remark' => $this->remark,
                'delivery_id' => $this->delivery_id,
                'delivery_cost' => $this->delivery_cost ?? 0,
                'shop_id' => $this->shop_id,
                'order_status' => $this->order_status,
                'transition_id' => $this->transition_id,
                'township_id' => $this->township_id,
                'payment_type_id' => count($this->payments) === 1 ? (($this->payments[0]['payment_type_id'] ?? null) ?: null) : null,
                'buyer_id' => $buyer?->id,
                'paid_amount' => 0,
                'due_date' => $this->paid_now < $this->net_total ? ($this->due_date ?: null) : null,
                'points_earned' => $buyer ? $this->points_earned : 0,
                'points_used' => $buyer ? $this->points_used : 0,
            ]);

            $generatedInvoiceNumber = 'DD' . str_pad($invoice->id, 6, '0', STR_PAD_LEFT);
            $invoice->update(['invoice_number' => $generatedInvoiceNumber]);

            // What the customer paid now; the rest is owed (Receivables)
            foreach ($this->payments as $payment) {
                if ((float) $payment['amount'] > 0) {
                    Credit::addInvoicePayment($invoice, (float) $payment['amount'], ($payment['payment_type_id'] ?? null) ?: null, $this->received_date, null, $buyer?->id);
                }
            }

            // Loyalty points (fails the whole invoice if more points are used than the customer has)
            if ($buyer) {
                LoyaltyPoints::applyToInvoice($invoice, $buyer, $this->points_earned, $this->points_used);
            }

            foreach ($this->invoiceItems as $formItem) {
                $item = Item::find($formItem['item_id']);

                $variant = $item->has_variants
                    ? $item->variants()->find($formItem['item_variant_id'] ?? 0)
                    : $item->defaultVariant();

                $invoice->items()->create([
                    'item_id' => $formItem['item_id'],
                    'item_variant_id' => $variant?->id,
                    'quantity' => $formItem['quantity'],
                    'unit_id' => $formItem['unit_id'],
                    'each_price' => $formItem['price'],
                    'unit_cost' => $item->is_service ? 0 : ($variant ? $variant->cost() : $item->each_price), // cost today, for profit
                ]);

                Stock::move($item->id, $variant?->id, -Stock::pieces(null, $formItem['quantity']));
            }
        });

        session()->flash('swal', [
            'icon' => 'success',
            'title' => __('Sale created successfully!'),
        ]);
        return redirect()->route('invoices.list');
    }
}
