<?php

namespace App\Livewire\Reports;

use App\Exports\InventoryReportExport;
use App\Models\Category;
use App\Models\Item;
use App\Models\Supplier;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;
use Maatwebsite\Excel\Facades\Excel;

#[Layout('layouts.app')]
class InventoryReport extends Component
{
    use WithPagination;

    public $filterDate = null;
    public $filterQuantity = 0;
    public $filterQuantityOperator = '>';
    public string $search = '';
    public $filterCategoryId = null;
    public string $supplierFilter = '';

    protected $queryString = [
        'filterDate' => ['except' => null],
        'filterQuantity' => ['except' => 0],
        'filterQuantityOperator' => ['except' => '>'],
        'search' => ['except' => ''],
        'filterCategoryId' => ['except' => null],
        'supplierFilter' => ['except' => ''],
    ];

    public function updating($name): void
    {
        if (array_key_exists($name, $this->queryString)) {
            $this->resetPage();
        }
    }

    public function render()
    {
        // Global totals (before any filters are applied)
        $globalTotalQuantity = Item::where('is_service', false)->sum('left_stock');
        $globalTotalAmount = Item::where('is_service', false)->sum(DB::raw('left_stock * each_price'));

        // Filtered query
        $baseQuery = Item::with('category', 'invoiceItems', 'supplier')
            ->forInventory($this->filterDate, $this->filterQuantity, $this->filterQuantityOperator,
                $this->search, $this->filterCategoryId, $this->supplierFilter);

        $totalQuantity = (clone $baseQuery)->sum('left_stock');
        $totalAmount = (clone $baseQuery)->sum(DB::raw('left_stock * each_price'));

        $items = $baseQuery->latest()->paginate(10);

        $categories = Category::all();

        return view('livewire.reports.inventory-report', [
            'items' => $items,
            'totalQuantity' => $totalQuantity,
            'totalAmount' => $totalAmount,
            'globalTotalQuantity' => $globalTotalQuantity,
            'globalTotalAmount' => $globalTotalAmount,
            'suppliers' => Supplier::orderBy('name')->get(['id', 'name']),
            'categories' => $categories,
        ]);
    }

    public function resetFilters()
    {
        $this->filterDate = null;
        $this->filterQuantity = 0;
        $this->filterQuantityOperator = '>';
        $this->search = '';
        $this->filterCategoryId = null;
        $this->supplierFilter = '';
        $this->resetPage();
    }

    public function export()
    {
        return Excel::download(new InventoryReportExport($this->filterDate, $this->filterQuantity, $this->filterQuantityOperator,
            $this->search, $this->filterCategoryId, $this->supplierFilter), 'inventory_report.xlsx');
    }
}
