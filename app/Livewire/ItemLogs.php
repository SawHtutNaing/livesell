<?php

namespace App\Livewire;

use App\Support\Permissions;
use App\Support\Stock;
use App\Models\Item;
use App\Models\ItemLog;
use App\Models\PurchaseItem;
use Livewire\Component;
use Livewire\WithPagination;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;

#[Layout('layouts.app')]
class ItemLogs extends Component
{
    use WithPagination;

    public Item $item;

    public $editing = null;
    public $logIdToDelete;

    public $type = 'in';
    public $unit_id = null; // Selected physical stock unit.
    public $quantity = 1;
    public $each_price = 0;
    public $total_cost_price = 0;
    public $note = '';

    public function mount(Item $item)
    {
        $this->item = $item;
        $this->unit_id = $item->unitPrices()->whereHas('unit', fn ($q) => $q->where('name', 'Pcs'))->value('unit_id');
        $this->updatedUnitId();
        $this->calculateTotal();
    }

    public function render()
    {
        return view('livewire.item-logs', [
            'logs' => $this->item->logs()->with('user', 'unit')->paginate(10),
        ]);
    }

    public function updatedUnitId(): void
    {
        $this->each_price = (float) $this->item->unitPrices()->where('unit_id', $this->unit_id)->value('cost_price');
        $this->calculateTotal();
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
            'quantity' => 'required|integer|min:1',
            'each_price' => 'required|numeric|min:0',
            'note' => 'nullable|string|max:255',
        ];
    }

    public function save()
    {
        Permissions::authorize($this->editing ? 'items.edit' : 'items.create');
        $this->validate();

        $this->validate(['unit_id' => ['required', \Illuminate\Validation\Rule::exists('item_unit', 'unit_id')->where('item_id', $this->item->id)]]);
        $unitId = (int) $this->unit_id;

        // What stock would be if the log being edited never existed
        $baseline = Stock::available($this->item->id, $unitId);
        $sameUnit = ! $this->editing || ! $unitId || (int) $this->editing->unit_id === $unitId;
        if ($this->editing && $sameUnit) {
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
            'unit_id' => $unitId,
            'user_id' => auth()->id(),
            'type' => $this->type,
            'quantity' => $this->quantity,
            'each_price' => $this->each_price,
            'total_cost_price' => $this->total_cost_price,
            'note' => $this->note,
        ];

        \Illuminate\Support\Facades\DB::transaction(function () use ($data) {
            if ($this->editing) {
                $this->reverseStockEffect($this->editing);
                $this->editing->update($data);
                $this->applyStockEffect($this->editing->fresh());
            } else {
                $this->applyStockEffect(ItemLog::create($data));
            }
        });

        $this->dispatch('swal:message', [
            'icon' => 'success',
            'title' => $this->editing ? __('Log updated successfully!') : __('Log added successfully!'),
        ]);

        $this->resetForm();
        $this->item->refresh();
    }

    private function applyStockEffect(ItemLog $log)
    {
        Stock::move($this->item->id, $log->unit_id, $log->type === 'in' ? $log->quantity : -$log->quantity);
        if ($log->type === 'in') {
            Stock::setCost($this->item->id, $log->unit_id, (float) $log->each_price); // in-logs set the cost price
        }
        $this->item->refresh();
    }

    private function reverseStockEffect(ItemLog $log)
    {
        Stock::move($this->item->id, $log->unit_id, $log->type === 'in' ? -$log->quantity : $log->quantity);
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
        $this->unit_id = $log->unit_id;
        $this->quantity = $log->quantity;
        $this->each_price = $log->each_price;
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
        \Illuminate\Support\Facades\DB::transaction(function () use ($log) {
            $this->reverseStockEffect($log);
            $log->delete();
        });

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
        $this->reset(['editing', 'note']);
        $this->type = 'in';
        $this->quantity = 1;
        $this->each_price = $this->item->each_price;
        $this->calculateTotal();
    }
}
