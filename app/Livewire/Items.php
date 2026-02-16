<?php

namespace App\Livewire;

use App\Models\Item;
use App\Models\Unit;
use App\Models\Owner;
use Livewire\Component;
use Livewire\WithPagination;
use Livewire\WithFileUploads;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\ItemsExport;
use Illuminate\Support\Facades\Storage;

#[Layout('layouts.app')]
class Items extends Component
{
    use WithPagination;
    use WithFileUploads;

    // Editing state
    public $editing = null;

    // Filters
    public $search = '';
    public $startDate = '';
    public $endDate = '';
    public $owner_id = null;

    // Form fields
    public $name = '';
    public $code = '';
    public $input_date = '';
    public $quantity = 1;
    public $unit_id = null;
    public $owner_id_form = null;
    public $each_price = 0;
    public $total_cost_price = 0;
    public $sell_price = 0;
    public $image = null;

    public function mount()
    {
        $this->input_date = now()->format('Y-m-d');
    }

    public function render()
    {
        $items = Item::with('unit', 'owner')
            ->where(function ($query) {
                $query->where('name', 'like', "%{$this->search}%")
                    ->orWhere('code', 'like', "%{$this->search}%");
            })
            ->when($this->startDate && $this->endDate, function ($query) {
                $query->whereBetween('input_date', [$this->startDate, $this->endDate]);
            })
            ->when($this->owner_id, function ($query) {
                $query->where('owner_id', $this->owner_id);
            })
            ->latest()
            ->paginate(10);

        $units = Unit::all();
        $owners = Owner::all();

        return view('livewire.items', [
            'items' => $items,
            'units' => $units,
            'owners' => $owners,
        ]);
    }

    // KEY FIX FOR MOBILE - specific update methods
    public function updatedQuantity($value)
    {
        $this->calculateTotalCost();
    }

    public function updatedEachPrice($value)
    {
        $this->calculateTotalCost();
    }

    private function calculateTotalCost()
    {
        $this->total_cost_price = (float)$this->quantity * (float)$this->each_price;
    }

    public function export()
    {
        return Excel::download(new ItemsExport($this->search, $this->startDate, $this->endDate), 'items.xlsx');
    }

    private function getValidationRules(): array
    {
        $rules = [
            'name' => 'required|string|max:255',
            'code' => 'required|string|max:50|unique:items,code',
            'input_date' => 'nullable|date',
            'quantity' => 'required|integer|min:1',
            'unit_id' => 'required|exists:units,id',
            'owner_id_form' => 'required|exists:owners,id',
            'each_price' => 'required|numeric|min:0',
            'sell_price' => 'required|numeric|min:0',
            'image' => 'nullable|image',
        ];

        if ($this->editing) {
            $rules['code'] = 'required|string|max:50|unique:items,code,' . $this->editing->id;
        }

        return $rules;
    }

    public function save()
    {
        // Validate
        $validated = $this->validate($this->getValidationRules());

        $data = [
            'name' => $this->name,
            'code' => $this->code,
            'input_date' => $this->input_date,
            'quantity' => $this->quantity,
            'unit_id' => $this->unit_id,
            'owner_id' => $this->owner_id_form,
            'each_price' => $this->each_price,
            'total_cost_price' => $this->total_cost_price,
            'sell_price' => $this->sell_price,
        ];

        // KEY FIX FOR FILE UPLOAD - check if image is object
        if ($this->image && is_object($this->image)) {
            $data['image'] = $this->image->store('items', 'public');
        }

        if ($this->editing) {
            // Delete old image if new one is uploaded
            if ($this->image && is_object($this->image) && $this->editing->image) {
                Storage::disk('public')->delete($this->editing->image);
            }

            $quantityDifference = $this->quantity - $this->editing->quantity;

            $this->editing->update($data);
            $this->editing->increment('left_stock', $quantityDifference);

            $this->dispatch('swal:message', [
                'icon' => 'success',
                'title' => 'Item updated successfully!',
            ]);
        } else {
            $data['left_stock'] = $this->quantity;
            Item::create($data);

            $this->dispatch('swal:message', [
                'icon' => 'success',
                'title' => 'Item created successfully!',
            ]);
        }

        $this->resetForm();
        $this->dispatch('item-saved');
    }

    public function edit($itemId)
    {
        $item = Item::findOrFail($itemId);

        $this->editing = $item;
        $this->name = $item->name;
        $this->code = $item->code;
        $this->input_date = $item->input_date ? $item->input_date->format('Y-m-d') : now()->format('Y-m-d');
        $this->quantity = $item->quantity;
        $this->unit_id = $item->unit_id;
        $this->owner_id_form = $item->owner_id;
        $this->each_price = $item->each_price;
        $this->total_cost_price = $item->total_cost_price;
        $this->sell_price = $item->sell_price;
        $this->image = null;
    }

    public function delete($itemId)
    {
        $this->dispatch('swal:confirm', [
            'title' => 'Are you sure?',
            'text' => 'You will not be able to recover this item!',
            'icon' => 'warning',
            'confirmButtonText' => 'Yes, delete it!',
            'onConfirm' => 'deleteConfirmed', // This event will be dispatched if confirmed
        ]);
        $this->itemIdToDelete = $itemId;
    }

    #[On('deleteConfirmed')]
    public function deleteConfirmed()
    {
        $item = Item::findOrFail($this->itemIdToDelete);

        if ($item->image) {
            Storage::disk('public')->delete($item->image);
        }

        $item->delete();

        $this->dispatch('swal:message', [
            'icon' => 'success',
            'title' => 'Item deleted successfully!',
        ]);
        $this->resetForm();
    }

    public function cancel()
    {
        $this->resetForm();
    }

    private function resetForm()
    {
        $this->reset([
            'editing',
            'name',
            'code',
            'input_date',
            'quantity',
            'unit_id',
            'owner_id_form',
            'each_price',
            'total_cost_price',
            'sell_price',
            'image'
        ]);

        $this->input_date = now()->format('Y-m-d');
        $this->quantity = 1;
    }
}
