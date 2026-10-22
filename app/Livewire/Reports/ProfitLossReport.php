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
    public $totalRefunds = 0;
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

        // Sales (refund invoices are counted separately below, not as revenue)
        $this->totalRevenue = Invoice::whereBetween('received_date', [$start, $end])
                                    ->where('invoice_type', 'sell')
                                    ->sum('net_total');

        // Money given back to customers in the period
        $this->totalRefunds = Invoice::whereBetween('received_date', [$start, $end])
                                    ->where('invoice_type', 'return')
                                    ->sum('net_total');

        // Calculate Total COGS (now representing Total Discounts)
        $this->totalCogs = Invoice::whereBetween('received_date', [$start, $end])
                                    ->where('invoice_type', 'sell')
                                    ->sum('discount');

        // Calculate Total Expenses
        $this->totalExpenses = ExpenseDetail::whereBetween('date', [$start, $end])
                                            ->sum('amount');

        $this->profitLoss = $this->totalRevenue - $this->totalRefunds - $this->totalCogs - $this->totalExpenses;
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
