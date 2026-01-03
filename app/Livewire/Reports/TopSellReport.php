<?php

namespace App\Livewire\Reports;

use App\Models\InvoiceItem;
use Livewire\Component;
use Livewire\WithPagination;
use Carbon\Carbon;

class TopSellReport extends Component
{
    use WithPagination;

    public $startDate;
    public $endDate;
    public $limit = 10;

    protected $queryString = [
        'startDate' => ['except' => ''],
        'endDate' => ['except' => ''],
        'limit' => ['except' => 10],
    ];

    public function mount()
    {
        $this->startDate = Carbon::now()->startOfMonth()->format('Y-m-d');
        $this->endDate = Carbon::now()->endOfMonth()->format('Y-m-d');
    }

    public function render()
    {
        $topSellingItems = InvoiceItem::query()
            ->selectRaw('item_id, sum(quantity) as total_quantity_sold')
            ->when($this->startDate, function ($query) {
                $query->whereHas('invoice', function ($subQuery) {
                    $subQuery->whereDate('received_date', '>=', $this->startDate);
                });
            })
            ->when($this->endDate, function ($query) {
                $query->whereHas('invoice', function ($subQuery) {
                    $subQuery->whereDate('received_date', '<=', $this->endDate);
                });
            })
            ->groupBy('item_id')
            ->orderByDesc('total_quantity_sold')
            ->with('item') // Eager load the item relationship
            ->limit($this->limit)
            ->get();

        return view('livewire.reports.top-sell-report', [
            'topSellingItems' => $topSellingItems,
        ]);
    }

    public function resetFilters()
    {
        $this->startDate = Carbon::now()->startOfMonth()->format('Y-m-d');
        $this->endDate = Carbon::now()->endOfMonth()->format('Y-m-d');
        $this->limit = 10;
        $this->resetPage();
    }
}
