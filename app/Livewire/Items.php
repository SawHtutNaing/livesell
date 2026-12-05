<?php

namespace App\Livewire;

use App\Support\Permissions;
use App\Models\Item;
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

    public $itemIdToDelete;

    // Filters
    public $search = '';
    public $startDate = '';
    public $endDate = '';
    public $owner_id = null;
    #[Url(as: 'low')]
    public $lowStockOnly = false;

    public bool $showImport = false;
    public $importFile = null;
    public array $importErrors = [];

    public function render()
    {
        $query = Item::with('category', 'owner', 'unitPrices.unit')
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
            ->orderByDesc('id');

        $items = (clone $query)->paginate(10);
        if ($items->currentPage() > $items->lastPage()) {
            $this->setPage($items->lastPage());
            $items = $query->paginate(10);
        }

        $owners = Owner::all();

        return view('livewire.items', [
            'items' => $items,
            'owners' => $owners,
            'barcodeToolsEnabled' => \App\Models\Setting::barcodeToolsEnabled(),
            'itemImagesEnabled' => \App\Models\Setting::itemImagesEnabled(),
        ]);
    }

    public function generateMissingBarcodes(): void
    {
        Permissions::authorize('items.edit');
        abort_unless(\App\Models\Setting::barcodeToolsEnabled(), 403);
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
        abort_unless(\App\Models\Setting::barcodeToolsEnabled(), 403);
        $count = Barcodes::fillMissing();
        $this->dispatch('swal:message', ['icon' => 'success', 'title' => __('Barcodes made for :n item(s).', ['n' => $count])]);
    }

    public function updating($property): void
    {
        if (in_array($property, ['search', 'owner_id', 'startDate', 'endDate', 'lowStockOnly'], true)) {
            $this->resetPage();
        }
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

        if ($item->image) {
            Storage::disk('public')->delete($item->image);
        }

        $item->delete();

        $this->dispatch('swal:message', [
            'icon' => 'success',
            'title' => __('Item deleted successfully!'),
        ]);
        $this->resetPage();
    }

}
