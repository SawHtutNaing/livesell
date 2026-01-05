<?php

namespace App\Livewire;

use App\Models\Unit;
use Livewire\Component;
use Livewire\WithPagination;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Authorize;
use Livewire\Attributes\Validate;

#[Authorize('manage-units')]
#[Layout('layouts.app')]
class Units extends Component
{
    use WithPagination;

    public ?Unit $editing = null;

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
        $this->validate();

        if ($this->editing) {
            $this->editing->update([
                'name' => $this->name,
                'count' => $this->count,
            ]);

            session()->flash('success', 'Unit updated successfully.');
        } else {
            Unit::create([
                'name' => $this->name,
                'count' => $this->count,
            ]);

            session()->flash('success', 'Unit created successfully.');
        }

        $this->resetForm();
    }

    public function edit(Unit $unit): void
    {
        $this->editing = $unit;
        $this->name = $unit->name;
        $this->count = $unit->count;
    }

    public function delete(Unit $unit): void
    {
        $unit->delete();
        session()->flash('success', 'Unit deleted successfully.');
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
