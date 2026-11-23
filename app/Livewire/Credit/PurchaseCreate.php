<?php

namespace App\Livewire\Credit;

use App\Models\Item;
use App\Models\PaymentType;
use App\Models\Supplier;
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
    public string $purchase_date = '';
    public ?string $due_date = null;
    public string $note = '';

    /** @var array<int, array{item_id:int, name:string, code:string, stock:int, quantity:int, unit_cost:float}> */
    public array $lines = [];

    public string $search = '';
    public array $searchResults = [];
    public string $scanCode = '';

    public float $paid_now = 0;
    public bool $paidEdited = false;
    public ?int $payment_type_id = null;

    public function mount(): void
    {
        Permissions::authorize('purchases.create');
        $this->purchase_date = now()->toDateString();
        $this->payment_type_id = PaymentType::orderBy('id')->value('id');
        $this->supplier_id = Supplier::orderBy('name')->value('id');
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
        $this->searchResults = strlen($term) < 2 ? [] : Item::query()
            ->where(fn ($q) => $q->where('name', 'like', "%{$term}%")->orWhere('code', 'like', "%{$term}%")->orWhere('barcode', $term))
            ->limit(8)->get(['id', 'name', 'code'])->toArray();
    }

    public function addItem(int $itemId, bool $fromScan = false): void
    {
        $item = Item::with('unitPrices.unit')->findOrFail($itemId);
        $this->lines[] = ['item_id' => $item->id, 'unit_id' => null,
            'units' => $item->unitPrices->map(fn ($r) => ['id' => $r->unit_id, 'name' => $r->unit->name])->all(),
            'name' => $item->name, 'code' => $item->code, 'stock' => 0, 'quantity' => 1, 'unit_cost' => 0];
        $this->afterChange($fromScan);
    }

    /** A size / colour picked on a line: its stock and last cost price. */
    public function setLineUnit(int $index, $unitId): void
    {
        $row = \App\Models\ItemUnit::where('item_id', $this->lines[$index]['item_id'] ?? 0)->where('unit_id', $unitId)->first();
        $this->lines[$index]['unit_id'] = $row?->unit_id;
        $this->lines[$index]['stock'] = $row?->left_stock ?? 0;
        $this->lines[$index]['unit_cost'] = (float) ($row?->cost_price ?? 0);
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

        $scanned = Item::findByScan($code);
        if (! $scanned) {
            $this->addError('scanCode', __('No item with barcode or code ":code". Add it on the Items page first.', ['code' => $code]));
            return;
        }
        $this->addItem($scanned->id, true);
    }

    public function removeLine(int $index): void
    {
        unset($this->lines[$index]);
        $this->lines = array_values($this->lines);
        $this->syncPaid();
    }

    public function updatedLines(): void
    {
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
        $this->validate([
            'supplier_id' => ['required', TenantRule::exists('suppliers')],
            'purchase_date' => 'required|date',
            'due_date' => 'nullable|date',
            'note' => 'nullable|string|max:255',
            'lines' => 'required|array|min:1',
            'lines.*.item_id' => ['required', TenantRule::exists('items')],
            'lines.*.quantity' => 'required|integer|min:1',
            'lines.*.unit_cost' => 'required|numeric|min:0',
            'paid_now' => 'required|numeric|min:0|max:' . $this->total(),
            'payment_type_id' => ['nullable', TenantRule::exists('payment_types')],
        ], [
            'lines.required' => 'Add at least one item.',
            'supplier_id.required' => 'Choose a supplier (add one on the Suppliers page first).',
        ]);

        foreach ($this->lines as $i => $line) {
            if (! \App\Models\ItemUnit::where('item_id', $line['item_id'])->where('unit_id', $line['unit_id'] ?? 0)->exists()) {
                $this->addError("lines.$i.unit_id", __('Choose a unit.'));
                return;
            }
        }

        $purchase = Purchasing::create([
            'supplier_id' => $this->supplier_id,
            'purchase_date' => $this->purchase_date,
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
