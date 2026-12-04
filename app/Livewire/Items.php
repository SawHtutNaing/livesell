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
use Illuminate\Support\Facades\DB;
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

    /** Stock and four prices for each physical unit. */
    public array $stockUnits = [];

    #[\Livewire\Attributes\Locked]
    public array $savedStocks = [];


    /** Import from Excel */
    public bool $showImport = false;
    public $importFile = null;
    public array $importErrors = [];
    public $low_stock_alert = '';
    public $input_date = '';
    public $category_id = null;
    public $owner_id_form = null;
    public $supplier_id = null;
    public $image = null;

    public function mount()
    {
        $this->input_date = now()->format('Y-m-d');
        $this->resetUnits();
    }

    public function render()
    {
        $items = Item::with('category', 'owner', 'supplier', 'unitPrices.unit')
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
            ->orderByDesc('id')
            ->paginate(10);

        $categories = Category::all();
        $owners = Owner::all();

        return view('livewire.items', [
            'items' => $items,
            'categories' => $categories,
            'owners' => $owners,
            'suppliers' => \App\Models\Supplier::orderBy('name')->get(['id', 'name']),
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

    // ------------------------------------------------------------ Delete all items

    /** Shop admins only, and they must type DELETE to confirm. */
    public function deleteAll(): void
    {
        Permissions::authorize('items.delete');
        abort_unless(\Illuminate\Support\Facades\Gate::allows('manage-users'), 403);

        $count = Item::count();
        if ($count === 0) {
            $this->dispatch('swal:message', ['icon' => 'info', 'title' => __('There are no items to delete.')]);
            return;
        }

        $this->dispatch('swal:confirm', [
            'title' => __('Delete ALL :n items?', ['n' => number_format($count)]),
            'text' => __('Every item with its unit prices, stock and log is deleted, together with every sale, refund and purchase. Customers, suppliers, categories and expenses are kept. This cannot be undone.'),
            'icon' => 'warning',
            'confirmButtonText' => __('Yes, delete everything'),
            'requireText' => 'DELETE',
            'inputLabel' => __('Type DELETE to confirm'),
            'onConfirm' => 'deleteAllItemsConfirmed',
        ]);
    }

    #[\Livewire\Attributes\On('deleteAllItemsConfirmed')]
    public function deleteAllConfirmed(): void
    {
        Permissions::authorize('items.delete');
        abort_unless(\Illuminate\Support\Facades\Gate::allows('manage-users'), 403);

        $done = \App\Support\ItemCleaner::wipeAll();
        $this->resetForm();
        $this->resetPage();

        $this->dispatch('swal:message', [
            'icon' => 'success',
            'title' => __('All items deleted.'),
            'text' => __(':items items, :invoices invoices and :purchases purchases deleted.', [
                'items' => number_format($done['items']),
                'invoices' => number_format($done['invoices']),
                'purchases' => number_format($done['purchases']),
            ]),
            'timer' => 6000,
        ]);
    }

    // ------------------------------------------------------------ Excel import

    public function openImport(): void
    {
        Permissions::authorize('items.create');
        $this->reset(['importFile', 'importErrors']);
        $this->resetValidation('importFile');
        $this->showImport = true;
    }

    public function closeImport(): void
    {
        $this->reset(['showImport', 'importFile', 'importErrors']);
    }

    public function downloadSample()
    {
        Permissions::authorize('items.create');

        return Excel::download(new \App\Exports\ItemImportSample, 'items-import-sample.xlsx');
    }

    public function import(): void
    {
        Permissions::authorize('items.create');
        $this->importErrors = [];
        $this->validate(
            ['importFile' => ['required', 'file', 'mimes:xlsx,xls', 'max:5120']],
            [],
            ['importFile' => __('Excel file')]
        );

        try {
            $import = \App\Support\ItemImport::fromFile($this->importFile->getRealPath());
        } catch (\Throwable $e) {
            $this->importErrors = [__('This file cannot be read. Save it as .xlsx and try again.')];
            return;
        }

        if (! $import->check()) {
            $this->importErrors = $import->errors;
            $this->dispatch('swal:message', ['icon' => 'error', 'title' => __('Nothing was saved'), 'text' => __('Fix the rows below and upload again.')]);
            return;
        }

        $done = $import->save();
        $this->closeImport();
        $this->resetPage();
        $this->dispatch('swal:message', [
            'icon' => 'success',
            'title' => __('Import done'),
            'text' => __(':created new item(s), :updated updated, :qty added to stock.', [
                'created' => $done['created'], 'updated' => $done['updated'], 'qty' => number_format($done['quantity']),
            ]),
        ]);
    }

    public function export()
    {
        return Excel::download(new ItemsExport($this->search, $this->startDate, $this->endDate), 'items.xlsx');
    }

    private function resetUnits(): void
    {
        $this->stockUnits = [];
        $this->savedStocks = [];
        foreach (['Pcs', 'Dz'] as $name) {
            $this->stockUnits[$name] = ['stock' => 0, 'cost' => 0, 'retail' => 0, 'medium' => '', 'wholesale' => ''];
        }
    }

    public function save()
    {
        Permissions::authorize($this->editing ? 'items.edit' : 'items.create');
        $id = $this->editing?->id;
        $this->validate([
            'name' => ['required', 'string', 'max:255', TenantRule::unique('items', 'name')->ignore($id)],
            'code' => ['required', 'string', 'max:50', TenantRule::unique('items', 'code')->ignore($id)],
            'barcode' => ['nullable', 'string', 'max:64', TenantRule::unique('items', 'barcode')->ignore($id)],
            'category_id' => ['required', TenantRule::exists('categories')],
            'owner_id_form' => ['required', TenantRule::exists('owners')],
            'supplier_id' => ['nullable', TenantRule::exists('suppliers')],
            'input_date' => 'required|date', 'image' => 'nullable|image|max:4096',
            'low_stock_alert' => 'nullable|integer|min:0',
            'stockUnits' => 'required|array:Pcs,Dz|size:2',
            'stockUnits.Pcs' => 'required|array', 'stockUnits.Dz' => 'required|array',
            'stockUnits.*.stock' => 'required|integer|min:0|max:1000000',
            'stockUnits.*.cost' => 'required|numeric|min:0',
            'stockUnits.*.retail' => 'required|numeric|min:0',
            'stockUnits.*.medium' => 'nullable|numeric|min:0',
            'stockUnits.*.wholesale' => 'nullable|numeric|min:0',
        ]);
        $data = ['name' => trim($this->name), 'code' => trim($this->code),
            'barcode' => trim((string) $this->barcode) ?: null, 'category_id' => $this->category_id,
            'owner_id' => $this->owner_id_form, 'supplier_id' => $this->supplier_id ?: null, 'input_date' => $this->input_date,
            'low_stock_alert' => $this->low_stock_alert === '' ? null : $this->low_stock_alert];
        if (is_object($this->image)) { $data['image'] = $this->image->store('items', 'public'); }
        DB::transaction(function () use ($id, $data) {
            $item = $id ? Item::lockForUpdate()->findOrFail($id) : Item::create($data + ['quantity' => 0, 'left_stock' => 0, 'each_price' => 0, 'total_cost_price' => 0]);
            if ($id) { $item->update($data); }
            foreach (['Pcs', 'Dz'] as $name) {
                $unit = \App\Models\Unit::firstOrCreate(['name' => $name]);
                $row = $item->unitPrices()->where('unit_id', $unit->id)->lockForUpdate()->firstOrFail();
                $form = $this->stockUnits[$name];
                $diff = (int) $form['stock'] - (int) ($this->savedStocks[$name] ?? 0);
                if ($row->left_stock + $diff < 0) {
                    throw \Illuminate\Validation\ValidationException::withMessages(['stockUnits.'.$name.'.stock' => __('Not enough stock for the selected unit.')]);
                }
                $row->update(['price' => $form['retail'], 'medium_price' => $form['medium'] === '' ? null : $form['medium'],
                    'wholesale_price' => $form['wholesale'] === '' ? null : $form['wholesale'], 'cost_price' => $form['cost'],
                    'quantity' => max(0, $row->quantity + $diff), 'left_stock' => $row->left_stock + $diff]);
                if ($diff) {
                    ItemLog::create(['item_id' => $item->id, 'unit_id' => $unit->id, 'user_id' => auth()->id(),
                        'type' => $diff > 0 ? 'in' : 'out', 'quantity' => abs($diff), 'each_price' => $form['cost'],
                        'total_cost_price' => abs($diff) * (float) $form['cost'], 'note' => 'Stock count']);
                }
            }
            \App\Support\Stock::syncItem($item);
        });
        $this->dispatch('swal:message', ['icon' => 'success', 'title' => __('Item saved successfully!')]);
        $this->resetForm();
        $this->dispatch('item-saved');
    }

    public function edit($itemId)
    {
        Permissions::authorize('items.edit');
        $this->editing = Item::with('unitPrices.unit')->findOrFail($itemId);
        foreach (['name', 'code', 'barcode', 'category_id', 'low_stock_alert'] as $field) { $this->$field = $this->editing->$field; }
        $this->owner_id_form = $this->editing->owner_id;
        $this->supplier_id = $this->editing->supplier_id;
        $this->input_date = $this->editing->input_date?->format('Y-m-d') ?? now()->toDateString();
        $this->image = null;
        $this->resetUnits();
        foreach ($this->editing->unitPrices as $row) {
            $this->savedStocks[$row->unit->name] = $row->left_stock;
            $this->stockUnits[$row->unit->name] = ['stock' => $row->left_stock, 'cost' => $row->cost_price,
                'retail' => $row->price, 'medium' => $row->medium_price ?? '', 'wholesale' => $row->wholesale_price ?? ''];
        }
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
            'category_id',
            'owner_id_form',
            'supplier_id',
            'image',
            'stockUnits',
        ]);

        $this->input_date = now()->format('Y-m-d');
        $this->resetUnits();
    }
}
