<?php

namespace App\Livewire\Credit;

use App\Models\Purchase;
use App\Models\Supplier;
use App\Support\Permissions;
use App\Support\Purchasing;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class Purchases extends Component
{
    use WithPagination;

    public ?int $supplier_id = null;
    public string $status = ''; // '' | unpaid | paid
    public string $startDate = '';
    public string $endDate = '';

    public ?int $openId = null; // purchase whose lines are shown
    public ?int $idToDelete = null;

    public function mount(): void
    {
        Permissions::authorize('purchases.list');
    }

    public function updating($name): void
    {
        if (in_array($name, ['supplier_id', 'status', 'startDate', 'endDate'], true)) {
            $this->resetPage();
        }
    }

    public function toggle(int $id): void
    {
        $this->openId = $this->openId === $id ? null : $id;
    }

    public function delete(int $id): void
    {
        Permissions::authorize('purchases.delete');
        $this->idToDelete = $id;
        $this->dispatch('swal:confirm', [
            'title' => __('Delete this purchase?'),
            'text' => __('Its stock is taken back out and its payments are removed.'),
            'icon' => 'warning',
            'confirmButtonText' => __('Yes, delete it'),
            'onConfirm' => 'purchaseDeleteConfirmed',
        ]);
    }

    #[On('purchaseDeleteConfirmed')]
    public function deleteConfirmed(): void
    {
        Permissions::authorize('purchases.delete');
        $purchase = Purchase::findOrFail($this->idToDelete);

        try {
            Purchasing::delete($purchase);
        } catch (ValidationException $e) {
            $this->dispatch('swal:message', ['icon' => 'error', 'title' => collect($e->errors())->flatten()->first()]);
            return;
        }

        $this->dispatch('swal:message', ['icon' => 'success', 'title' => __('Purchase :number deleted.', ['number' => $purchase->purchase_number])]);
    }

    public function render()
    {
        $purchases = Purchase::query()
            ->with('supplier', 'items.item', 'items.unit', 'user')
            ->when($this->supplier_id, fn ($q) => $q->where('supplier_id', $this->supplier_id))
            ->when($this->status === 'unpaid', fn ($q) => $q->unpaid())
            ->when($this->status === 'paid', fn ($q) => $q->whereColumn('paid_amount', '>=', 'total'))
            ->when($this->startDate, fn ($q) => $q->whereDate('purchase_date', '>=', $this->startDate))
            ->when($this->endDate, fn ($q) => $q->whereDate('purchase_date', '<=', $this->endDate))
            ->latest('purchase_date')->latest('id')
            ->paginate(15);

        return view('livewire.credit.purchases', [
            'purchases' => $purchases,
            'suppliers' => Supplier::orderBy('name')->get(['id', 'name']),
        ]);
    }
}
