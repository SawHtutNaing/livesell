<?php

namespace App\Livewire\Reports;

use App\Models\Item;
use App\Models\Category;
use App\Models\Owner;
use Livewire\Component;
use Livewire\WithPagination;
use Livewire\Attributes\Layout;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\InventoryReportExport;
use Illuminate\Support\Facades\DB;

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
        $baseQuery = \App\Support\Inventory::query()->with('category', 'owner')
            ->where('item_unit.left_stock', in_array($this->filterQuantityOperator, ['>', '>=', '=', '<', '<=']) ? $this->filterQuantityOperator : '>', (int) $this->filterQuantity)
            ->when($this->filterDate, fn ($q) => $q->whereDate('items.input_date', '>=', $this->filterDate))
            ->when($this->search !== '', fn ($q) => $q->where(fn ($q) => $q->where('items.name', 'like', "%{$this->search}%")->orWhere('items.code', 'like', "%{$this->search}%")))
            ->when($this->filterOwnerId, fn ($q) => $q->where('items.owner_id', $this->filterOwnerId))
            ->when($this->filterCategoryId, fn ($q) => $q->where('items.category_id', $this->filterCategoryId));
        $totalQuantity = \App\Support\Inventory::totals($baseQuery);
        $totalAmount = \App\Support\Inventory::value($baseQuery);
        $globalTotalQuantity = \App\Support\Inventory::totals(\App\Support\Inventory::query());
        $globalTotalAmount = \App\Support\Inventory::value(\App\Support\Inventory::query());
        $items = $baseQuery->orderByDesc('items.id')->orderBy('item_unit.id')->paginate(20);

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
        return Excel::download(new InventoryReportExport($this->filterDate, $this->filterQuantity, $this->filterQuantityOperator, $this->search, $this->filterOwnerId, $this->filterCategoryId), 'inventory_report.xlsx');
    }
}
