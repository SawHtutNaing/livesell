<?php

namespace App\Livewire\Reports;

use App\Models\ExpenseDetail;
use App\Models\Invoice;
use Livewire\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Authorize;
use Carbon\Carbon;

#[Authorize('view-reports')]
#[Layout('layouts.app')]
class ProfitLossReport extends Component
{
    public $startDate;
    public $endDate;

    public $totalRevenue = 0;
    public $totalCogs = 0;
    public $totalExpenses = 0;
    public $profitLoss = 0;

    protected $queryString = [
        'startDate' => ['except' => ''],
        'endDate' => ['except' => ''],
    ];

    public function mount()
    {
        $this->startDate = Carbon::now()->startOfMonth()->format('Y-m-d');
        $this->endDate = Carbon::now()->endOfMonth()->format('Y-m-d');
        $this->generateReport();
    }

    public function generateReport()
    {
        $start = Carbon::parse($this->startDate)->startOfDay();
        $end = Carbon::parse($this->endDate)->endOfDay();

        // Calculate Total Revenue
        $this->totalRevenue = Invoice::whereBetween('received_date', [$start, $end])
                                    ->sum('net_total');

        // Calculate Total COGS (Cost of Goods Sold)
        // This requires iterating through invoice items and their original item costs.
        $invoiceItems = \App\Models\InvoiceItem::whereHas('invoice', function ($query) use ($start, $end) {
            $query->whereBetween('received_date', [$start, $end]);
        })->with('item')->get();

        $this->totalCogs = 0;
        foreach ($invoiceItems as $invoiceItem) {
            if ($invoiceItem->item) {
                // Assuming 'each_price' in Item model is the cost price
                $this->totalCogs += ($invoiceItem->quantity * $invoiceItem->item->each_price) - $invoiceItem->discount - $invoiceItem->lost_amount;
            }
        }

        // Calculate Total Expenses
        $this->totalExpenses = ExpenseDetail::whereBetween('date', [$start, $end])
                                            ->sum('amount');

        $this->profitLoss = $this->totalRevenue - $this->totalCogs - $this->totalExpenses;
    }

    public function resetFilters()
    {
        $this->startDate = Carbon::now()->startOfMonth()->format('Y-m-d');
        $this->endDate = Carbon::now()->endOfMonth()->format('Y-m-d');
        $this->generateReport();
    }

    public function render()
    {
        return view('livewire.reports.profit-loss-report');
    }
}
