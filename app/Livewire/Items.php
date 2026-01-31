<?php

namespace App\Livewire;

use App\Models\Item;
use App\Models\Unit;
use App\Models\Owner;
use Livewire\Component;
use Livewire\WithPagination;
use Livewire\WithFileUploads;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Authorize;
use Livewire\Attributes\Validate;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\ItemsExport;
use Illuminate\Support\Facades\Storage;

#[Layout('layouts.app')]
class Items extends Component
{
    use WithPagination;
    use WithFileUploads;

    public ?Item $editing = null;
    public string $search = '';
    public string $startDate = '';
    public string $endDate = '';
    public ?int $owner_id = null;

    // Form fields
    #[Validate('required|string|max:255')]
    public string $name = '';

    #[Validate('required|string|max:50|unique:items,code')]
    public string $code = '';

    #[Validate('nullable|date')]
    public string $input_date;

    #[Validate('required|integer|min:1')]
    public int $quantity = 0;

    #[Validate('required|exists:units,id')]
    public int $unit_id;

    #[Validate('required|numeric|min:0')]
    public float $each_price = 0;

    public float $total_cost_price = 0;

    #[Validate('required|numeric|min:0')]
    public float $sell_price = 0;

    #[Validate('nullable|image|max:1024')] // 1MB Max
    public $image;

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

    public function updated($propertyName)
    {
        if (in_array($propertyName, ['quantity', 'each_price'])) {
            $this->total_cost_price = (int)$this->quantity * (float)$this->each_price;
        }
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
            'quantity' => 'required|integer|min:0',
            'unit_id' => 'required|exists:units,id',
            'owner_id' => 'required|exists:owners,id',
            'each_price' => 'required|numeric|min:0',
            'sell_price' => 'required|numeric|min:0',
            'image' => 'nullable|image|max:1024', // 1MB Max
        ];

        if ($this->editing) {
            $rules['code'] = 'required|string|max:50|unique:items,code,' . $this->editing->id;
            $rules['image'] = 'nullable|image|max:1024'; // Allow updating image
        }

        return $rules;
    }


    public function save(): void
    {
        $this->validate($this->getValidationRules());

        $data = [
            'name' => $this->name,
            'code' => $this->code,
            'input_date' => $this->input_date,
            'quantity' => $this->quantity,
            'unit_id' => $this->unit_id,
            'owner_id' => $this->owner_id,
            'each_price' => $this->each_price,
            'total_cost_price' => $this->total_cost_price,
            'sell_price' => $this->sell_price,
        ];

        if ($this->image) {
            $data['image'] = $this->image->store('items', 'public');
        }

        if ($this->editing) {
            if ($this->image && $this->editing->image) {
                Storage::disk('public')->delete($this->editing->image);
            }
            $this->editing->update($data);

            // Adjust stock based on quantity change
            $quantityDifference = $this->quantity - $this->editing->getOriginal('quantity');
            $this->editing->increment('left_stock', $quantityDifference);


            session()->flash('success', 'Item updated successfully.');
        } else {
            // New items have their left_stock initialized to their quantity
            $data['left_stock'] = $this->quantity;
            Item::create($data);

            session()->flash('success', 'Item created successfully.');
        }

        $this->resetForm();
    }

    public function edit(Item $item): void
    {
        $this->editing = $item;
        $this->name = $item->name;
        $this->code = $item->code;
        $this->input_date = $item->input_date ? $item->input_date->format('Y-m-d') : now()->format('Y-m-d');
        $this->quantity = $item->quantity;
        $this->unit_id = $item->unit_id;
        $this->owner_id = $item->owner_id;
        $this->each_price = $item->each_price;
        $this->total_cost_price = $item->total_cost_price;
        $this->sell_price = $item->sell_price;
        $this->image = null;
    }

    public function delete(Item $item): void
    {
        if ($item->image) {
            Storage::disk('public')->delete($item->image);
        }
        $item->delete();
        session()->flash('success', 'Item deleted successfully.');
        $this->resetForm();
    }

    public function cancel(): void
    {
        $this->resetForm();
    }

    private function resetForm(): void
    {
        $this->reset();
        $this->mount();
    }
}
