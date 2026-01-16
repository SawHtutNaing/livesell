<?php

namespace App\Livewire\Reports;

use App\Models\Item;
use Livewire\Component;
use Livewire\WithPagination;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Authorize;
use Carbon\Carbon;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\InventoryReportExport;

#[Authorize('view-reports')]
#[Layout('layouts.app')]
class InventoryReport extends Component
{
    use WithPagination;

    public $filterDate;
    public $filterQuantity;
    public $filterQuantityOperator = '>'; // Default to greater than
    public string $search = '';

    protected $queryString = [
        'filterDate' => ['except' => ''],
        'filterQuantity' => ['except' => ''],
        'filterQuantityOperator' => ['except' => '>'],
        'search' => ['except' => ''],
    ];

    public function mount()
    {
        if (empty($this->filterDate)) {
            $this->filterDate = Carbon::now()->subYear()->format('Y-m-d');
        }
        if (empty($this->filterQuantity)) {
            $this->filterQuantity = 0;
        }
    }

    public function render()
    {
        $items = Item::query()
            ->where(function ($query) {
                $query
                ->where('left_stock', $this->filterQuantityOperator, $this->filterQuantity)
                      ->whereDate('input_date', '<=', $this->filterDate);
                if (!empty($this->search)) {
                    $query->where(function ($q) {
                        $q->where('name', 'like', "%{$this->search}%")
                          ->orWhere('code', 'like', "%{$this->search}%");
                    });
                }
            })
            ->paginate(10);

        return view('livewire.reports.inventory-report', [
            'items' => $items,
        ]);
    }

    public function resetFilters()
    {
        $this->filterDate = Carbon::now()->subYear()->format('Y-m-d');
        $this->filterQuantity = 0;
        $this->filterQuantityOperator = '>';
        $this->resetPage();
    }

    public function export()
    {
        return Excel::download(new InventoryReportExport($this->filterDate, $this->filterQuantity, $this->filterQuantityOperator, $this->search), 'inventory_report.xlsx');
    }
}
