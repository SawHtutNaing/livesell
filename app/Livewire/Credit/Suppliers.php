<?php

namespace App\Livewire\Credit;

use App\Models\Purchase;
use App\Models\Supplier;
use App\Support\Permissions;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class Suppliers extends Component
{
    use WithPagination;

    public string $search = '';

    public ?int $editingId = null;
    public string $name = '';
    public string $phone = '';
    public string $address = '';
    public string $note = '';

    public ?int $idToDelete = null;

    public function mount(): void
    {
        Permissions::authorize('suppliers.list');
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function edit(int $id): void
    {
        Permissions::authorize('suppliers.edit');
        $s = Supplier::findOrFail($id);
        $this->editingId = $s->id;
        $this->name = $s->name;
        $this->phone = (string) $s->phone;
        $this->address = (string) $s->address;
        $this->note = (string) $s->note;
    }

    public function cancel(): void
    {
        $this->reset(['editingId', 'name', 'phone', 'address', 'note']);
        $this->resetErrorBag();
    }

    public function save(): void
    {
        Permissions::authorize($this->editingId ? 'suppliers.edit' : 'suppliers.create');
        $data = $this->validate([
            'name' => 'required|string|max:255',
            'phone' => 'nullable|string|max:50',
            'address' => 'nullable|string|max:255',
            'note' => 'nullable|string|max:255',
        ]);

        Supplier::updateOrCreate(['id' => $this->editingId], $data);

        $this->dispatch('swal:message', ['icon' => 'success', 'title' => $this->editingId ? __('Supplier updated.') : __('Supplier added.')]);
        $this->cancel();
    }

    public function delete(int $id): void
    {
        Permissions::authorize('suppliers.delete');
        $this->idToDelete = $id;
        $this->dispatch('swal:confirm', [
            'title' => __('Delete this supplier?'),
            'icon' => 'warning',
            'confirmButtonText' => __('Yes, delete it'),
            'onConfirm' => 'supplierDeleteConfirmed',
        ]);
    }

    #[On('supplierDeleteConfirmed')]
    public function deleteConfirmed(): void
    {
        Permissions::authorize('suppliers.delete');
        $supplier = Supplier::findOrFail($this->idToDelete);

        if ($supplier->purchases()->exists()) {
            $this->dispatch('swal:message', ['icon' => 'error', 'title' => __('This supplier has purchases. Delete the purchases first.')]);
            return;
        }

        $supplier->delete();
        $this->dispatch('swal:message', ['icon' => 'success', 'title' => __('Supplier deleted.')]);
    }

    public function render()
    {
        $suppliers = Supplier::query()
            ->when($this->search !== '', fn ($q) => $q->where(fn ($q) => $q->where('name', 'like', "%{$this->search}%")->orWhere('phone', 'like', "%{$this->search}%")))
            ->withCount('purchases')
            ->withSum(['purchases as owes' => fn ($q) => $q->unpaid()], \Illuminate\Support\Facades\DB::raw('total - paid_amount'))
            ->orderBy('name')
            ->paginate(15);

        return view('livewire.credit.suppliers', ['suppliers' => $suppliers]);
    }
}
