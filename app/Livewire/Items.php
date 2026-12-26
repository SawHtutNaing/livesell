<?php

namespace App\Livewire;

use App\Exports\ItemsExport;
use App\Models\Category;
use App\Models\Item;
use App\Models\Supplier;
use App\Support\Barcodes;
use App\Support\Permissions;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;
use Maatwebsite\Excel\Facades\Excel;

#[Layout('layouts.app')]
class Items extends Component
{
    use \App\Livewire\Concerns\EditsItems;
    use WithFileUploads;
    use WithPagination;

    // Editing state
    public $itemIdToDelete;

    // Filters
    public $search = '';

    public string $supplierFilter = '';

    public ?int $categoryFilter = null;

    public $startDate = '';

    public $endDate = '';

    #[Url(as: 'low')]
    public $lowStockOnly = false;

    /** Import from Excel */
    public bool $showImport = false;

    public $importFile = null;

    public array $importErrors = [];

    public function mount()
    {
        Permissions::authorize('items.list');
        $this->input_date = now()->format('Y-m-d');
    }

    public function render()
    {
        $query = Item::with('category', 'aliases', 'supplier')
            ->forItemList($this->search, $this->startDate, $this->endDate, $this->lowStockOnly, $this->supplierFilter, $this->categoryFilter)
            ->latest()->latest('id');
        $items = (clone $query)->paginate(10);

        // The final row of a page can be removed or stop matching after an edit.
        if ($items->currentPage() > $items->lastPage()) {
            $this->setPage($items->lastPage());
            $items = $query->paginate(10);
        }

        $categories = Category::orderBy('name')->get();

        $variantOptions = \App\Models\Setting::firstOrCreate([])->variantOptions();

        return view('livewire.items', [
            'variantsOn' => $variantOptions['size'] || $variantOptions['color'],
            'priceUnits' => \App\Support\ItemSizes::priceUnits(),
            'items' => $items,
            'suppliers' => Supplier::orderBy('name')->get(['id', 'name']),
            'categories' => $categories,
        ]);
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

    public function updating($name): void
    {
        if (in_array($name, ['search', 'categoryFilter', 'supplierFilter', 'lowStockOnly', 'startDate', 'endDate'], true)) {
            $this->resetPage();
        }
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
            'text' => __('Every item with its sizes, prices, stock and log is deleted, together with every sale, refund and purchase. Customers, suppliers, categories and expenses are kept. This cannot be undone.'),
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
            'text' => __(':items items, :invoices sales and :purchases purchases deleted.', [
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

        return Excel::download(new \App\Exports\ItemImportSample, 'vehicle-items-import-sample.xlsx');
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
        return Excel::download(new ItemsExport($this->search, $this->startDate, $this->endDate, $this->lowStockOnly, $this->supplierFilter, $this->categoryFilter), 'items.xlsx');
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
}
