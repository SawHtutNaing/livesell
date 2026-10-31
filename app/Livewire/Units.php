<?php

namespace App\Livewire;

use App\Support\TenantRule;

use App\Support\Permissions;
use App\Models\Unit;
use Livewire\Component;
use Livewire\WithPagination;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Validate;
use Livewire\Attributes\On; // Added this line

#[Layout('layouts.app')]
class Units extends Component
{
    use WithPagination;

    public ?Unit $editing = null;
    public $unitIdToDelete; // Added public property for deletion

    public string $name = '';

    public int $count = 1;

    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255', TenantRule::unique('units', 'name')->ignore($this->editing?->id)],
            'count' => 'required|integer|min:1|max:100000',
        ];
    }

    public function render()
    {
        $units = Unit::latest()->paginate(10);
        return view('livewire.units', [
            'units' => $units,
        ]);
    }

    public function save(): void
    {
        Permissions::authorize($this->editing ? 'units.edit' : 'units.create');
        $this->validate();

        if ($this->editing) {
            $this->editing->update([
                'name' => $this->name,
                'count' => $this->count,
            ]);

            $this->dispatch('swal:message', [
                'icon' => 'success',
                'title' => __('Unit updated successfully!'),
            ]);
        } else {
            Unit::create([
                'name' => $this->name,
                'count' => $this->count,
            ]);

            $this->dispatch('swal:message', [
                'icon' => 'success',
                'title' => __('Unit created successfully!'),
            ]);
        }

        $this->resetForm();
    }

    public function edit(Unit $unit): void
    {
        Permissions::authorize('units.edit');
        $this->editing = $unit;
        $this->name = $unit->name;
        $this->count = $unit->count;
    }

    public function delete(Unit $unit): void
    {
        Permissions::authorize('units.delete');
        $this->dispatch('swal:confirm', [
            'title' => __('Are you sure?'),
            'text' => __('You will not be able to recover this unit!'),
            'icon' => 'warning',
            'confirmButtonText' => __('Yes, delete it!'),
            'onConfirm' => 'deleteConfirmed', // This event will be dispatched if confirmed
        ]);
        $this->unitIdToDelete = $unit->id;
    }

    #[On('deleteConfirmed')]
    public function deleteConfirmed(): void
    {
        Permissions::authorize('units.delete');
        $unit = Unit::findOrFail($this->unitIdToDelete);
        if (\App\Models\InvoiceItem::where('unit_id', $unit->id)->exists()) {
            $this->dispatch('swal:message', ['icon' => 'error', 'title' => __('Cannot delete'), 'text' => __('This unit is used on invoices, so it cannot be deleted.')]);
            return;
        }
        if (\App\Models\ItemUnit::where('unit_id', $unit->id)->exists()) {
            $this->dispatch('swal:message', ['icon' => 'error', 'title' => __('Cannot delete'), 'text' => __('Items have prices in this unit. Remove those prices first.')]);
            return;
        }

        $unit->delete();
        $this->dispatch('swal:message', [
            'icon' => 'success',
            'title' => __('Unit deleted successfully!'),
        ]);
        $this->resetForm();
    }

    public function cancel(): void
    {
        $this->resetForm();
    }

    private function resetForm(): void
    {
        $this->reset('name', 'count', 'editing');
    }
}
