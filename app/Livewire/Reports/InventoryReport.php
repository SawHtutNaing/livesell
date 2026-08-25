<?php

namespace App\Livewire\Reports;

use App\Models\Item;
use App\Models\Category;
use App\Models\Owner;
use Livewire\Component;
use Livewire\WithPagination;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Authorize;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\InventoryReportExport;
use Illuminate\Support\Facades\DB;

#[Authorize('view-reports')]
#[Layout('layouts.app')]
class InventoryReport extends Component
{
    use WithPagination;

    public $filterDate = null;
    public $filterQuantity = 0;
    public $filterQuantityOperator = '>';
    public string $search = '';
    public $filterOwnerId = null;
    public $filterCategoryId = null;

    protected $queryString = [
        'filterDate' => ['except' => null],
        'filterQuantity' => ['except' => 0],
        'filterQuantityOperator' => ['except' => '>'],
        'search' => ['except' => ''],
        'filterOwnerId' => ['except' => null],
        'filterCategoryId' => ['except' => null],
    ];

    public function mount()
    {
        //
    }

    public function render()
    {
        // Global totals (before any filters are applied)
        $globalTotalQuantity = Item::sum('left_stock');
        $globalTotalAmount = Item::sum(DB::raw('left_stock * each_price'));

        // Filtered query
        $baseQuery = Item::query()
            ->with('category', 'owner', 'invoiceItems')
            ->where(function ($query) {
                $query->where('left_stock', $this->filterQuantityOperator, $this->filterQuantity);

                if (!empty($this->filterDate)) {
                    $query->whereDate('input_date', '>=', $this->filterDate);
                }

                if (!empty($this->search)) {
                    $query->where(function ($q) {
                        $q->where('name', 'like', "%{$this->search}%")
                          ->orWhere('code', 'like', "%{$this->search}%");
                    });
                }

                if ($this->filterOwnerId) {
                    $query->where('owner_id', $this->filterOwnerId);
                }

                if ($this->filterCategoryId) {
                    $query->where('category_id', $this->filterCategoryId);
                }
            });

        $totalQuantity = (clone $baseQuery)->sum('left_stock');
        $totalAmount = (clone $baseQuery)->sum(DB::raw('left_stock * each_price'));

        $items = $baseQuery->latest()->paginate(10);

        $owners = Owner::all();
        $categories = Category::all();

        return view('livewire.reports.inventory-report', [
            'items' => $items,
            'totalQuantity' => $totalQuantity,
            'totalAmount' => $totalAmount,
            'globalTotalQuantity' => $globalTotalQuantity,
            'globalTotalAmount' => $globalTotalAmount,
            'owners' => $owners,
            'categories' => $categories,
        ]);
    }

    public function resetFilters()
    {
        $this->filterDate = null;
        $this->filterQuantity = 0;
        $this->filterQuantityOperator = '>';
        $this->search = '';
        $this->filterOwnerId = null;
        $this->filterCategoryId = null;
        $this->resetPage();
    }

    public function export()
    {
        return Excel::download(new InventoryReportExport($this->filterDate, $this->filterQuantity, $this->filterQuantityOperator, $this->search), 'inventory_report.xlsx');
    }
}
