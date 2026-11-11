<?php

namespace App\Livewire;

use App\Support\Permissions;
use App\Support\TenantRule;
use App\Models\Item;
use App\Models\ItemLog;
use App\Models\Category;
use App\Models\Owner;
use Livewire\Component;
use Livewire\WithPagination;
use App\Support\Barcodes;
use Livewire\Attributes\Url;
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
    public $itemIdToDelete;

    // Filters
    public $search = '';
    public $startDate = '';
    public $endDate = '';
    public $owner_id = null;
    #[Url(as: 'low')]
    public $lowStockOnly = false;

    // Form fields
    public $name = '';
    public $code = '';
    public $barcode = '';
    public $low_stock_alert = '';
    public $input_date = '';
    public $quantity = 1;
    public $category_id = null;
    public $owner_id_form = null;
    public $each_price = 0;
    public $total_cost_price = 0;
    public $image = null;

    public function mount()
    {
        $this->input_date = now()->format('Y-m-d');
    }

    public function render()
    {
        $items = Item::with('category', 'owner')
            ->where(function ($query) {
                $query->where('name', 'like', "%{$this->search}%")
                    ->orWhere('code', 'like', "%{$this->search}%")
                    ->orWhere('barcode', $this->search);
            })
            ->when($this->startDate && $this->endDate, function ($query) {
                $query->whereBetween('input_date', [$this->startDate, $this->endDate]);
            })
            ->when($this->owner_id, function ($query) {
                $query->where('owner_id', $this->owner_id);
            })
            ->when($this->lowStockOnly, fn ($query) => $query->lowStock())
            ->latest()
            ->paginate(10);

        $categories = Category::all();
        $owners = Owner::all();

        $variantOptions = \App\Models\Setting::firstOrCreate([])->variantOptions();

        return view('livewire.items', [
            'variantsOn' => $variantOptions['size'] || $variantOptions['color'],
            'items' => $items,
            'categories' => $categories,
            'owners' => $owners,
        ]);
    }

    /**
     * Fill the barcode field with a new in-store barcode (saved with the item).
     */
    public function generateBarcode(): void
    {
        Permissions::authorize($this->editing ? 'items.edit' : 'items.create');
        $this->barcode = Barcodes::generate($this->editing ?: null);
        $this->resetErrorBag('barcode');
    }

    public function generateMissingBarcodes(): void
    {
        Permissions::authorize('items.edit');
        $missing = Item::where(fn ($q) => $q->whereNull('barcode')->orWhere('barcode', ''))->count();
        if ($missing === 0) {
            $this->dispatch('swal:message', ['icon' => 'info', 'title' => __('Every item already has a barcode.')]);
            return;
        }

        $this->dispatch('swal:confirm', [
            'title' => __('Make barcodes for :n item(s)?', ['n' => $missing]),
            'text' => __('Items that already have a barcode are not changed.'),
            'icon' => 'question',
            'confirmButtonText' => __('Yes, make them'),
            'onConfirm' => 'generateMissingBarcodesConfirmed',
        ]);
    }

    #[On('generateMissingBarcodesConfirmed')]
    public function generateMissingBarcodesConfirmed(): void
    {
        Permissions::authorize('items.edit');
        $count = Barcodes::fillMissing();
        $this->dispatch('swal:message', ['icon' => 'success', 'title' => __('Barcodes made for :n item(s).', ['n' => $count])]);
    }

    public function updatingLowStockOnly(): void
    {
        $this->resetPage();
    }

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
            'code' => ['required', 'string', 'max:50', TenantRule::unique('items', 'code')],
            'barcode' => ['nullable', 'string', 'max:64', TenantRule::unique('items', 'barcode')],
            'input_date' => 'nullable|date',
            'quantity' => 'required|integer|min:1',
            'category_id' => ['required', TenantRule::exists('categories')],
            'owner_id_form' => ['required', TenantRule::exists('owners')],
            'each_price' => 'required|numeric|min:0',
            'low_stock_alert' => 'nullable|integer|min:0|max:1000000',
            'image' => 'nullable|image|max:4096', // 4 MB
        ];

        if ($this->editing) {
            $rules['code'] = ['required', 'string', 'max:50', TenantRule::unique('items', 'code')->ignore($this->editing->id)];
            $rules['barcode'] = ['nullable', 'string', 'max:64', TenantRule::unique('items', 'barcode')->ignore($this->editing->id)];
        }

        // nor the barcode of a size / colour
        $rules['barcode'][] = function ($attribute, $value, $fail) {
            if (trim((string) $value) !== '' && \App\Models\ItemVariant::where('barcode', trim($value))->exists()) {
                $fail(__('This barcode is already used by a size or colour.'));
            }
        };

        return $rules;
    }

    public function save()
    {
        Permissions::authorize($this->editing ? 'items.edit' : 'items.create');
        $this->validate($this->getValidationRules());

        $data = [
            'name' => $this->name,
            'code' => $this->code,
            'barcode' => trim((string) $this->barcode) ?: null,
            'input_date' => $this->input_date,
            'quantity' => $this->quantity,
            'category_id' => $this->category_id,
            'owner_id' => $this->owner_id_form,
            'each_price' => $this->each_price,
            'total_cost_price' => $this->total_cost_price,
            'low_stock_alert' => $this->low_stock_alert === '' || $this->low_stock_alert === null ? null : (int) $this->low_stock_alert,
        ];

        if ($this->image && is_object($this->image)) {
            $data['image'] = $this->image->store('items', 'public');
        }

        if ($this->editing) {
            if ($this->image && is_object($this->image) && $this->editing->image) {
                Storage::disk('public')->delete($this->editing->image);
            }

            $quantityDifference = $this->quantity - $this->editing->quantity;

            $this->editing->update($data);
            if (! $this->editing->has_variants) {
                \App\Support\Stock::move($this->editing->id, null, (int) $quantityDifference);
            } // items with sizes / colours: stock is set per size on the Sizes / Colours page

            $this->dispatch('swal:message', [
                'icon' => 'success',
                'title' => __('Item updated successfully!'),
            ]);
        } else {
            $data['left_stock'] = $this->quantity;
            $item = Item::create($data);

            ItemLog::create([
                'item_id' => $item->id,
                'user_id' => auth()->id(),
                'type' => 'in',
                'quantity' => $this->quantity,
                'each_price' => $this->each_price,
                'total_cost_price' => $this->total_cost_price,
                'note' => 'Initial stock (item created)',
            ]);

            $this->dispatch('swal:message', [
                'icon' => 'success',
                'title' => __('Item created successfully!'),
            ]);
        }

        $this->resetForm();
        $this->dispatch('item-saved');
    }

    public function edit($itemId)
    {
        Permissions::authorize('items.edit');
        $item = Item::findOrFail($itemId);

        $this->editing = $item;
        $this->name = $item->name;
        $this->code = $item->code;
        $this->barcode = (string) $item->barcode;
        $this->low_stock_alert = $item->low_stock_alert === null ? '' : (string) $item->low_stock_alert;
        $this->input_date = $item->input_date ? $item->input_date->format('Y-m-d') : now()->format('Y-m-d');
        $this->quantity = $item->quantity;
        $this->category_id = $item->category_id;
        $this->owner_id_form = $item->owner_id;
        $this->each_price = $item->each_price;
        $this->total_cost_price = $item->total_cost_price;
        $this->image = null;
    }

    public function delete($itemId)
    {
        Permissions::authorize('items.delete');
        $this->dispatch('swal:confirm', [
            'title' => __('Are you sure?'),
            'text' => __('You will not be able to recover this item!'),
            'icon' => 'warning',
            'confirmButtonText' => __('Yes, delete it!'),
            'onConfirm' => 'deleteConfirmed',
        ]);
        $this->itemIdToDelete = $itemId;
    }

    #[On('deleteConfirmed')]
    public function deleteConfirmed()
    {
        Permissions::authorize('items.delete');
        $item = Item::findOrFail($this->itemIdToDelete);

        // Deleting it would silently change purchases (and what is owed to suppliers)
        if (\App\Models\PurchaseItem::where('item_id', $item->id)->exists()) {
            $this->dispatch('swal:message', [
                'icon' => 'error',
                'title' => __('This item is on a purchase. Delete the purchase first.'),
            ]);
            return;
        }

        if ($item->image) {
            Storage::disk('public')->delete($item->image);
        }

        $item->delete();

        $this->dispatch('swal:message', [
            'icon' => 'success',
            'title' => __('Item deleted successfully!'),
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
            'barcode',
            'low_stock_alert',
            'input_date',
            'quantity',
            'category_id',
            'owner_id_form',
            'each_price',
            'total_cost_price',
            'image'
        ]);

        $this->input_date = now()->format('Y-m-d');
        $this->quantity = 1;
    }
}
