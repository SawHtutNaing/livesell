<?php

namespace App\Livewire;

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

    #[Validate('required|string|max:255')]
    public string $name = '';

    #[Validate('required|integer|min:1')]
    public int $count = 1;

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
                'title' => 'Unit updated successfully!',
            ]);
        } else {
            Unit::create([
                'name' => $this->name,
                'count' => $this->count,
            ]);

            $this->dispatch('swal:message', [
                'icon' => 'success',
                'title' => 'Unit created successfully!',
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
            'title' => 'Are you sure?',
            'text' => 'You will not be able to recover this unit!',
            'icon' => 'warning',
            'confirmButtonText' => 'Yes, delete it!',
            'onConfirm' => 'deleteConfirmed', // This event will be dispatched if confirmed
        ]);
        $this->unitIdToDelete = $unit->id;
    }

    #[On('deleteConfirmed')]
    public function deleteConfirmed(): void
    {
        Permissions::authorize('units.delete');
        $unit = Unit::findOrFail($this->unitIdToDelete);
        $unit->delete();
        $this->dispatch('swal:message', [
            'icon' => 'success',
            'title' => 'Unit deleted successfully!',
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
