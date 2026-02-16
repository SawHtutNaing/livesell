<?php

namespace App\Livewire\Reports;

use App\Models\Item;
use App\Models\Unit; // Corrected this line
use App\Models\Owner; // Added this line
use Livewire\Component;
use Livewire\WithPagination;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Authorize;
use Carbon\Carbon;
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
    public $filterOwnerId = null; // New filter property

    protected $queryString = [
        'filterDate' => ['except' => null],
        'filterQuantity' => ['except' => 0],
        'filterQuantityOperator' => ['except' => '>'],
        'search' => ['except' => ''],
        'filterOwnerId' => ['except' => null], // New query string parameter
    ];

    public function mount()
    {
        // Empty as property defaults and queryString handle initialization
    }

    public function render()
    {
        // Global totals (before any filters are applied)
        $globalBaseQuery = Item::query()
            ->with('unit', 'invoiceItems') // Eager load relationships for accessor
            ->join('units', 'items.unit_id', '=', 'units.id')
            ->select('items.*');

        $globalTotalQuantity = (clone $globalBaseQuery)->sum(DB::raw('items.left_stock * units.count'));
        $globalTotalAmount = (clone $globalBaseQuery)->sum(DB::raw('items.left_stock * units.count * items.sell_price'));

        // Filtered query for the table and filtered summary
        $baseQuery = Item::query()
            ->with('unit', 'invoiceItems') // Eager load relationships for accessor
            ->join('units', 'items.unit_id', '=', 'units.id')
            ->where(function ($query) {
                // Change filter for left_stock to use calculated total stock
                $query->whereRaw('items.left_stock * units.count ' . $this->filterQuantityOperator . ' ?', [$this->filterQuantity]);

                // Apply date filter only if filterDate is set
                if (!empty($this->filterDate)) {
                    $query->whereDate('input_date', '>=', $this->filterDate);
                }

                if (!empty($this->search)) {
                    $query->where(function ($q) {
                        $q->where('items.name', 'like', "%{$this->search}%")
                          ->orWhere('items.code', 'like', "%{$this->search}%");
                    });
                }
                // Apply owner filter
                if ($this->filterOwnerId) {
                    $query->where('items.owner_id', $this->filterOwnerId);
                }
            });

        // Calculate totals before pagination
        $totalQuantity = (clone $baseQuery)->sum(DB::raw('items.left_stock * units.count'));
        $totalAmount = (clone $baseQuery)->sum(DB::raw('items.left_stock * units.count * items.sell_price'));


        $items = $baseQuery->select('items.*') // Select items.* to avoid ambiguity and correctly hydrate Item models
            ->paginate(10);

        $owners = Owner::all(); // Fetch all owners for the filter dropdown

        return view('livewire.reports.inventory-report', [
            'items' => $items,
            'totalQuantity' => $totalQuantity,
            'totalAmount' => $totalAmount,
            'globalTotalQuantity' => $globalTotalQuantity, // Pass global totals
            'globalTotalAmount' => $globalTotalAmount,     // Pass global totals
            'owners' => $owners, // Pass owners to the view
        ]);
    }

    public function resetFilters()
    {
        $this->filterDate = null; // Reset to null
        $this->filterQuantity = 0;
        $this->filterQuantityOperator = '>';
        $this->search = ''; // Reset search as well
        $this->filterOwnerId = null; // Reset owner filter
        $this->resetPage();
    }

    public function export()
    {
        return Excel::download(new InventoryReportExport($this->filterDate, $this->filterQuantity, $this->filterQuantityOperator, $this->search), 'inventory_report.xlsx');
    }
}
