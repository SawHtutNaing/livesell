<?php

namespace App\Livewire;

use App\Support\Permissions;
use App\Support\TenantRule;
use App\Models\Item;
use App\Models\Unit;
use App\Models\Category;
use App\Models\ItemUnit;
use Livewire\Component;
use Livewire\WithPagination;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;

#[Layout('layouts.app')]
class ItemUnitPrices extends Component
{
    use WithPagination;

    // Filters
    public $search = '';
    public $category_id = null;

    // Modal state
    public $managingItem = null;

    // Pivot form
    public $pivotEditingId = null;
    public $unit_id = '';
    public $price = 0;

    // Delete state
    public $pivotIdToDelete;

    public function render()
    {
        $items = Item::with('category', 'unitPrices.unit')
            ->when($this->search, function ($query) {
                $query->where(function ($q) {
                    $q->where('name', 'like', "%{$this->search}%")
                        ->orWhere('code', 'like', "%{$this->search}%");
                });
            })
            ->when($this->category_id, function ($query) {
                $query->where('category_id', $this->category_id);
            })
            ->latest()
            ->paginate(10);

        $categories = Category::all();
        $units = Unit::all();

        return view('livewire.item-unit-prices', [
            'items' => $items,
            'categories' => $categories,
            'units' => $units,
        ]);
    }

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function updatingCategoryId()
    {
        $this->resetPage();
    }

    public function openManage($itemId)
    {
        $this->managingItem = Item::with('unitPrices.unit')->findOrFail($itemId);
        $this->resetPivotForm();
    }

    public function closeManage()
    {
        $this->managingItem = null;
        $this->resetPivotForm();
    }

    public function editPivot($pivotId)
    {
        Permissions::authorize('item_unit_prices.edit');
        $pivot = ItemUnit::findOrFail($pivotId);

        $this->pivotEditingId = $pivot->id;
        $this->unit_id = $pivot->unit_id;
        $this->price = $pivot->price;
    }

    public function savePivot()
    {
        Permissions::authorize($this->pivotEditingId ? 'item_unit_prices.edit' : 'item_unit_prices.create');
        $rules = [
            'unit_id' => ['required', TenantRule::exists('units')],
            'price' => 'required|numeric|min:0',
        ];

        $this->validate($rules);

        // Prevent duplicate unit for the same item
        $exists = ItemUnit::where('item_id', $this->managingItem->id)
            ->where('unit_id', $this->unit_id)
            ->when($this->pivotEditingId, function ($q) {
                $q->where('id', '!=', $this->pivotEditingId);
            })
            ->exists();

        if ($exists) {
            $this->addError('unit_id', __('This unit already has a price set for this item.'));
            return;
        }

        if ($this->pivotEditingId) {
            ItemUnit::findOrFail($this->pivotEditingId)->update([
                'unit_id' => $this->unit_id,
                'price' => $this->price,
            ]);

            $this->dispatch('swal:message', [
                'icon' => 'success',
                'title' => __('Unit price updated successfully!'),
            ]);
        } else {
            ItemUnit::create([
                'item_id' => $this->managingItem->id,
                'unit_id' => $this->unit_id,
                'price' => $this->price,
            ]);

            $this->dispatch('swal:message', [
                'icon' => 'success',
                'title' => __('Unit price added successfully!'),
            ]);
        }

        $this->managingItem->refresh()->load('unitPrices.unit');
        $this->resetPivotForm();
    }

    public function cancelPivotEdit()
    {
        $this->resetPivotForm();
    }

    public function deletePivot($pivotId)
    {
        Permissions::authorize('item_unit_prices.delete');
        $this->dispatch('swal:confirm', [
            'title' => __('Are you sure?'),
            'text' => __('This will remove the unit price for this item!'),
            'icon' => 'warning',
            'confirmButtonText' => __('Yes, delete it!'),
            'onConfirm' => 'pivotDeleteConfirmed',
        ]);
        $this->pivotIdToDelete = $pivotId;
    }

    #[On('pivotDeleteConfirmed')]
    public function pivotDeleteConfirmed()
    {
        Permissions::authorize('item_unit_prices.delete');
        ItemUnit::findOrFail($this->pivotIdToDelete)->delete();

        $this->dispatch('swal:message', [
            'icon' => 'success',
            'title' => __('Unit price deleted successfully!'),
        ]);

        if ($this->managingItem) {
            $this->managingItem->refresh()->load('unitPrices.unit');
        }

        $this->resetPivotForm();
    }

    private function resetPivotForm()
    {
        $this->reset(['pivotEditingId', 'unit_id', 'price']);
        $this->price = 0;
        $this->resetErrorBag();
    }
}
