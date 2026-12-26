<?php

namespace App\Livewire;

use App\Livewire\Concerns\EditsItems;
use App\Models\Category;
use App\Models\Supplier;
use App\Support\ItemSizes;
use App\Support\Permissions;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.app')]
class ItemCreate extends Component
{
    use EditsItems;
    use WithFileUploads;

    public function mount(): void
    {
        Permissions::authorize('items.create');
        $this->input_date = now()->toDateString();
    }

    public function edit($itemId): void
    {
        abort(404);
    }

    protected function afterItemSaved(): void
    {
        session()->flash('success', __('Item created successfully!'));
        $this->redirectRoute('items', navigate: true);
    }

    public function render()
    {
        Permissions::authorize('items.create');

        return view('livewire.item-create', [
            'suppliers' => Supplier::orderBy('name')->get(['id', 'name']),
            'categories' => Category::all(),
            'priceUnits' => ItemSizes::priceUnits(),
        ]);
    }
}
