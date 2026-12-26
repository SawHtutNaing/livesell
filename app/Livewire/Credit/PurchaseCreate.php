<?php

namespace App\Livewire\Credit;

use App\Models\Item;
use App\Models\ItemVariant;
use App\Models\PaymentType;
use App\Models\Supplier;
use App\Support\ItemSizes;
use App\Support\Permissions;
use App\Support\Purchasing;
use App\Support\TenantRule;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Buy stock from a supplier: scan or search the items, enter quantity and cost,
 * and how much is paid now. The rest is owed to the supplier (Payables).
 */
#[Layout('layouts.app')]
class PurchaseCreate extends Component
{
    public ?int $supplier_id = null;
    public bool $unknown_supplier = false;
    public string $purchase_date = '';
    public $baht_exchange_rate = null;
    public ?string $due_date = null;
    public string $note = '';

    /** @var array<int, array{item_id:int, name:string, code:string, item_supplier:?string, stock:int, quantity:int, unit_cost:float, sell_price:?string, current_price:?float}> */
    public array $lines = [];

    public string $search = '';
    public array $searchResults = [];
    public string $scanCode = '';

    public ?float $paid_now = 0;
    public bool $paidEdited = false;
    public ?int $payment_type_id = null;

    public function mount(): void
    {
        Permissions::authorize('purchases.create');
        $this->purchase_date = now()->toDateString();
        $this->payment_type_id = PaymentType::orderBy('id')->value('id');
    }

    public function updatedUnknownSupplier(): void
    {
        if ($this->unknown_supplier) {
            $this->supplier_id = null;
        }
        $this->resetValidation('supplier_id');
    }

    public function total(): float
    {
        return round(collect($this->lines)->sum(fn ($l) => (int) $l['quantity'] * (float) $l['unit_cost']), 2);
    }

    private function syncPaid(): void
    {
        if (! $this->paidEdited) {
            $this->paid_now = $this->total();
        }
    }

    public function updatedSearch(): void
    {
        $term = trim($this->search);
        $this->searchResults = strlen($term) < 2 ? [] : Item::query()->where('is_service', false)
            ->matchingSearch($term)
            ->limit(8)->get(['id', 'name', 'code'])->toArray();
    }

    public function addItem(int $itemId, bool $fromScan = false, ?int $variantId = null): void
    {
        $item = Item::findOrFail($itemId);
        if ($item->is_service) {
            $this->addError('lines', __('Services do not have stock or purchase costs.'));
            return;
        }
        // Items with sizes / colours: which one is picked on the line (a size barcode picks it)
        $variant = $item->has_variants
            ? ($variantId ? $item->variants()->where('active', true)->where('is_default', false)->find($variantId) : null)
            : $item->defaultVariant();

        foreach ($this->lines as $i => $line) {
            if ($line['item_id'] === $item->id && (int) ($line['item_variant_id'] ?? 0) === (int) $variant?->id && $variant) {
                $this->lines[$i]['quantity']++;
                $this->afterChange($fromScan);
                return;
            }
        }

        $this->lines[] = [
            'item_id' => $item->id,
            'item_variant_id' => $variant?->id,
            'variants' => $item->has_variants
                ? $item->variants()->where(fn ($q) => $q->where('is_default', false)->where('active', true))->get()
                    ->map(fn ($v) => ['id' => $v->id, 'label' => $v->label])->all()
                : [],
            'name' => $item->name,
            'code' => (string) $item->code,
            'item_supplier' => $item->supplier?->name,
            'stock' => $variant ? $variant->stock() : (int) $item->left_stock,
            'quantity' => 1,
            'sell_price' => null,
            'current_price' => $this->currentPrice($item, $variant),
            'unit_cost' => $variant ? $variant->cost() : (float) $item->each_price, // last cost price
        ];
        $this->afterChange($fromScan);
    }

    private function currentPrice(Item $item, ?ItemVariant $variant): ?float
    {
        if (! $item->has_variants) {
            return $item->referencePrices()['retail'];
        }

        $retail = ItemSizes::priceUnits()->firstWhere('level', 'retail');

        return $retail ? $variant?->priceFor($retail->id) : null;
    }

    /** A price entered for one size must not be applied to another. */
    public function setLineVariant(int $index, $variantId): void
    {
        if (! isset($this->lines[$index])) {
            return;
        }
        $item = Item::findOrFail($this->lines[$index]['item_id']);
        $variant = $item->variants()->where('active', true)->where('is_default', false)->find((int) $variantId);
        if ($this->lines[$index]['item_variant_id'] !== $variant?->id) {
            $this->lines[$index]['sell_price'] = null;
            $this->resetValidation("lines.$index.sell_price");
        }
        $this->resetValidation("lines.$index.item_variant_id");
        $this->lines[$index]['item_variant_id'] = $variant?->id;
        $this->lines[$index]['current_price'] = $this->currentPrice($item, $variant);
        if ($variant) {
            $this->lines[$index]['stock'] = $variant->stock();
            $this->lines[$index]['unit_cost'] = $variant->cost();
        }
        $this->syncPaid();
    }

    private function afterChange(bool $fromScan): void
    {
        $this->search = '';
        $this->searchResults = [];
        $this->syncPaid();
        if ($fromScan) {
            $this->dispatch('scanned');
        }
    }

    public function scan(): void
    {
        $code = trim($this->scanCode);
        $this->scanCode = '';
        $this->resetErrorBag('scanCode');
        if ($code === '') {
            return;
        }

        $scanned = Item::findVariantByScan($code);
        if (! $scanned?->item) {
            $this->addError('scanCode', __('No item with barcode or code ":code". Add it on the Items page first.', ['code' => $code]));
            return;
        }
        $this->addItem($scanned->item->id, true, $scanned->is_default ? null : $scanned->id);
    }

    public function removeLine(int $index): void
    {
        unset($this->lines[$index]);
        $this->lines = array_values($this->lines);
        $this->resetValidation('lines.*');
        $this->syncPaid();
    }

    public function updatedLines($value, $key): void
    {
        if (str_ends_with((string) $key, '.sell_price')) {
            $this->resetValidation('lines.'.$key);
            return;
        }
        foreach ($this->lines as $i => $l) {
            $this->lines[$i]['quantity'] = max(1, (int) $l['quantity']);
            $this->lines[$i]['unit_cost'] = max(0, round((float) $l['unit_cost'], 2));
        }
        $this->syncPaid();
    }

    public function updatedPaidNow(): void
    {
        $this->paidEdited = true;
        $this->paid_now = max(0, min(round((float) $this->paid_now, 2), $this->total()));
    }

    public function payInFull(): void
    {
        $this->paidEdited = false;
        $this->syncPaid();
    }

    public function save()
    {
        Permissions::authorize('purchases.create');
        if ($this->unknown_supplier) {
            $this->supplier_id = null;
        }

        $this->validate([
            'supplier_id' => [$this->unknown_supplier ? 'nullable' : 'required', 'integer', TenantRule::exists('suppliers')],
            'purchase_date' => 'required|date',
            'baht_exchange_rate' => 'nullable|numeric|gt:0|max:9999999999|decimal:0,6',
            'due_date' => 'nullable|date',
            'note' => 'nullable|string|max:255',
            'lines' => 'required|array|min:1',
            'lines.*.item_id' => ['required', TenantRule::exists('items')],
            'lines.*.quantity' => 'required|integer|min:1',
            'lines.*.unit_cost' => 'required|numeric|min:0',
            'lines.*.sell_price' => 'nullable|numeric|min:0|max:99999999.99|decimal:0,2',
            'paid_now' => 'required|numeric|min:0|max:' . $this->total(),
            'payment_type_id' => ['nullable', TenantRule::exists('payment_types')],
        ], [
            'lines.required' => 'Add at least one item.',
            'supplier_id.required' => __('Choose a supplier or check "Unknown supplier".'),
            'supplier_id.exists' => __('This supplier is unavailable. Choose another supplier.'),
        ], ['lines.*.sell_price' => __('Sell price')]);

        foreach ($this->lines as $i => $line) {
            if (filled($line['sell_price'] ?? null)) {
                Permissions::authorize('items.edit');
            }
            if (Item::find($line['item_id'])?->has_variants && ! ($line['item_variant_id'] ?? null)) {
                $this->addError("lines.$i.item_variant_id", __('Choose a size / colour.'));
                return;
            }
        }

        $purchase = Purchasing::create([
            'supplier_id' => $this->supplier_id,
            'purchase_date' => $this->purchase_date,
            'baht_exchange_rate' => $this->baht_exchange_rate ?: null,
            'due_date' => $this->paid_now < $this->total() ? ($this->due_date ?: null) : null,
            'note' => $this->note ?: null,
        ], $this->lines, (float) $this->paid_now, $this->payment_type_id);

        session()->flash('swal', ['icon' => 'success', 'title' => __('Purchase :number saved. Stock updated.', ['number' => $purchase->purchase_number])]);

        return $this->redirect(route('purchases.index'), navigate: true);
    }

    public function render()
    {
        return view('livewire.credit.purchase-create', [
            'suppliers' => Supplier::orderBy('name')->get(['id', 'name']),
            'paymentTypes' => PaymentType::orderBy('id')->get(),
            'total' => $this->total(),
        ]);
    }
}
