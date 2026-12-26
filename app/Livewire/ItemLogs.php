<?php

namespace App\Livewire;

use App\Models\Item;
use App\Models\ItemLog;
use App\Models\PurchaseItem;
use App\Models\Supplier;
use App\Support\Permissions;
use App\Support\Stock;
use App\Support\TenantRule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class ItemLogs extends Component
{
    use WithPagination;

    public Item $item;

    public $editing = null;
    public $logIdToDelete;

    public string $supplierFilter = '';
    public $supplier_id = null;
    public $type = 'in';
    public $item_variant_id = null; // size / colour, for items that have them
    public $quantity = 1;
    public $each_price = 0;
    public $baht_exchange_rate = null;
    public $total_cost_price = 0;
    public $note = '';

    public function mount(Item $item)
    {
        $this->item = $item;
        $this->each_price = $item->each_price;
        $this->calculateTotal();
    }

    public function render()
    {
        return view('livewire.item-logs', [
            'suppliers' => Supplier::orderBy('name')->get(['id', 'name']),
            'logs' => $this->item->logs()->forStockSupplier($this->supplierFilter)
                ->with('user', 'variant', 'supplier', 'purchaseItem.purchase.supplier')->paginate(10),
        ]);
    }

    public function updatedSupplierFilter(): void
    {
        $this->resetPage();
    }

    public function updatedQuantity() { $this->calculateTotal(); }
    public function updatedEachPrice() { $this->calculateTotal(); }

    private function calculateTotal()
    {
        $this->total_cost_price = round((float) $this->quantity * (float) $this->each_price, 2);
    }

    protected function rules(): array
    {
        return [
            'type' => 'required|in:in,out',
            'supplier_id' => ['nullable', 'integer', TenantRule::exists('suppliers')],
            'quantity' => 'required|integer|min:1',
            'each_price' => 'required|numeric|min:0',
            'baht_exchange_rate' => 'nullable|numeric|gt:0|max:9999999999|decimal:0,6',
            'note' => 'nullable|string|max:255',
        ];
    }

    public function save()
    {
        Permissions::authorize($this->editing ? 'items.edit' : 'items.create');
        abort_if($this->item->is_service, 422, __('Services do not have stock or purchase costs.'));
        if ($this->type !== 'in') {
            $this->baht_exchange_rate = null;
            $this->supplier_id = null;
        }
        $this->validate();
        $this->calculateTotal();

        if ($this->item->has_variants) {
            $this->validate(['item_variant_id' => ['required', \Illuminate\Validation\Rule::exists('item_variants', 'id')->where('item_id', $this->item->id)]]);
        }
        $variantId = $this->item->has_variants ? (int) $this->item_variant_id : null;

        // What stock would be if the log being edited never existed
        $baseline = Stock::available($this->item->id, $variantId);
        $sameVariant = ! $this->editing || ! $variantId || (int) $this->editing->item_variant_id === $variantId;
        if ($this->editing && $sameVariant) {
            $baseline = $this->editing->type === 'in'
                ? $baseline - $this->editing->quantity
                : $baseline + $this->editing->quantity;
        }

        if ($this->type === 'out' && $this->quantity > $baseline) {
            $this->addError('quantity', __('Not enough stock available. Only :n left.', ['n' => $baseline]));
            return;
        }

        $data = [
            'item_id' => $this->item->id,
            'item_variant_id' => $variantId ?? $this->item->defaultVariant()->id,
            'user_id' => auth()->id(),
            'type' => $this->type,
            'supplier_id' => $this->supplier_id === '' ? null : $this->supplier_id,
            'quantity' => $this->quantity,
            'each_price' => $this->each_price,
            'baht_exchange_rate' => $this->type === 'in' ? ($this->baht_exchange_rate ?: null) : null,
            'total_cost_price' => $this->total_cost_price,
            'note' => $this->note,
        ];

        if ($this->editing) {
            $this->reverseStockEffect($this->editing);
            $this->editing->update($data);
            $this->applyStockEffect($this->editing->fresh());
        } else {
            $log = ItemLog::create($data);
            $this->applyStockEffect($log);
        }

        $this->dispatch('swal:message', [
            'icon' => 'success',
            'title' => $this->editing ? __('Log updated successfully!') : __('Log added successfully!'),
        ]);

        $this->resetForm();
        $this->item->refresh();
    }

    private function applyStockEffect(ItemLog $log)
    {
        Stock::move($this->item->id, $log->item_variant_id, $log->type === 'in' ? $log->quantity : -$log->quantity);
        $hasNewerPurchase = ItemLog::where('item_id', $this->item->id)->where('type', 'in')
            ->where('id', '>', $log->id)
            ->when($this->item->has_variants, fn ($query) => $query->where('item_variant_id', $log->item_variant_id))
            ->exists();
        if ($log->type === 'in' && ! $hasNewerPurchase) {
            Stock::setCost($this->item->id, $log->item_variant_id, (float) $log->each_price); // in-logs set the cost price
        }
        $this->item->refresh();
    }

    private function reverseStockEffect(ItemLog $log)
    {
        Stock::move($this->item->id, $log->item_variant_id, $log->type === 'in' ? -$log->quantity : $log->quantity);
        $this->item->refresh();
    }

    /**
     * Stock that came in with a purchase is changed from the Purchases page, so the
     * purchase, the stock and what is owed to the supplier stay the same.
     */
    private function guardPurchaseLog(int $logId): bool
    {
        $purchase = PurchaseItem::where('item_log_id', $logId)->with('purchase')->first()?->purchase;
        if ($purchase) {
            $this->dispatch('swal:message', [
                'icon' => 'info',
                'title' => __('This stock came in with purchase :number. Change it on the Purchases page.', ['number' => $purchase->purchase_number]),
            ]);

            return true;
        }

        return false;
    }

    public function edit($logId)
    {
        Permissions::authorize('items.edit');
        if ($this->guardPurchaseLog((int) $logId)) {
            return;
        }
        $log = ItemLog::where('item_id', $this->item->id)->findOrFail($logId);
        $this->editing = $log;
        $this->type = $log->type;
        $this->supplier_id = $log->supplier_id;
        $this->item_variant_id = $log->item_variant_id;
        $this->quantity = $log->quantity;
        $this->each_price = $log->each_price;
        $this->baht_exchange_rate = $log->baht_exchange_rate;
        $this->note = $log->note;
        $this->calculateTotal();
    }

    public function delete($logId)
    {
        Permissions::authorize('items.delete');
        if ($this->guardPurchaseLog((int) $logId)) {
            return;
        }
        $this->dispatch('swal:confirm', [
            'title' => __('Are you sure?'),
            'text' => __('This will reverse its effect on stock.'),
            'icon' => 'warning',
            'confirmButtonText' => __('Yes, delete it!'),
            'onConfirm' => 'deleteConfirmed',
        ]);
        $this->logIdToDelete = $logId;
    }

    #[On('deleteConfirmed')]
    public function deleteConfirmed()
    {
        Permissions::authorize('items.delete');
        if ($this->guardPurchaseLog((int) $this->logIdToDelete)) {
            return;
        }
        $log = ItemLog::where('item_id', $this->item->id)->findOrFail($this->logIdToDelete);
        $this->reverseStockEffect($log);
        $log->delete();

        $this->dispatch('swal:message', [
            'icon' => 'success',
            'title' => __('Log deleted successfully!'),
        ]);
        $this->item->refresh();
    }

    public function cancel()
    {
        $this->resetForm();
    }

    private function resetForm()
    {
        $this->reset(['editing', 'note', 'baht_exchange_rate', 'supplier_id']);
        $this->type = 'in';
        $this->quantity = 1;
        $this->each_price = $this->item->each_price;
        $this->calculateTotal();
    }
}
