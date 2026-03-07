<?php

namespace App\Livewire\Reports;

use App\Models\InvoiceItem;
use Livewire\Component;
use Livewire\WithPagination;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Authorize;
use Carbon\Carbon;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\TopSellReportExport;

// #[Authorize('view-top-sell')]
#[Layout('layouts.app')]
class TopSellReport extends Component
{
    use WithPagination;

    public $startDate;
    public $endDate;
    public $limit = 10;
    public string $search = '';

    protected $queryString = [
        'startDate' => ['except' => ''],
        'endDate' => ['except' => ''],
        'limit' => ['except' => 10],
        'search' => ['except' => ''],
    ];

    public function mount()
    {
        $this->startDate = Carbon::now()->startOfMonth()->format('Y-m-d');
        $this->endDate = Carbon::now()->endOfMonth()->format('Y-m-d');
    }

    public function render()
    {
        $topSellingItems = InvoiceItem::query()
            ->join('units', 'invoice_items.unit_id', '=', 'units.id')
            ->selectRaw('invoice_items.item_id, sum(invoice_items.quantity * units.count) as total_quantity_sold')
            ->when($this->startDate, function ($query) {
                $query->whereHas('invoice', function ($subQuery) {
                    $subQuery->whereDate('created_at', '>=', $this->startDate);
                });
            })
            ->when($this->endDate, function ($query) {
                $query->whereHas('invoice', function ($subQuery) {
                    $subQuery->whereDate('created_at', '<=', $this->endDate);
                });
            })
            ->when($this->search, function ($query) {
                $query->whereHas('item', function ($subQuery) {
                    $subQuery->where('name', 'like', "%{$this->search}%")
                             ->orWhere('code', 'like', "%{$this->search}%");
                });
            })
            ->groupBy('invoice_items.item_id')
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

    public function export()
    {
        return Excel::download(new TopSellReportExport($this->startDate, $this->endDate, $this->limit, $this->search), 'top_sell_report.xlsx');
    }
}
