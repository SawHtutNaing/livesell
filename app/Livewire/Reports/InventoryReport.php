<?php

namespace App\Livewire\Reports;

use App\Models\Item;
use Livewire\Component;
use Livewire\WithPagination;
use Carbon\Carbon;

class InventoryReport extends Component
{
    use WithPagination;

    public $filterDate;
    public $filterQuantity;
    public $filterQuantityOperator = '>'; // Default to greater than

    protected $queryString = [
        'filterDate' => ['except' => ''],
        'filterQuantity' => ['except' => ''],
        'filterQuantityOperator' => ['except' => '>'],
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
            ->where('left_stock', $this->filterQuantityOperator, $this->filterQuantity)
            ->whereDate('input_date', '<=', $this->filterDate)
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
}
