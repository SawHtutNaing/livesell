<?php

namespace App\Livewire\Reports;

use App\Support\Profit;
use App\Models\ExpenseDetail;
use App\Models\Invoice;
use Livewire\Component;
use Livewire\Attributes\Layout;
use Carbon\Carbon;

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
    public $totalDiscounts = 0;
    public $grossProfit = 0;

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

        $summary = Profit::summary($start, $end);

        $this->totalRevenue = $summary['sales'];
        $this->totalRefunds = $summary['refunds'];
        $this->totalDiscounts = $summary['discounts'];
        // Cost price of what was sold, saved on each line on the day it was sold
        $this->totalCogs = $summary['cogs'];
        $this->grossProfit = $summary['gross_profit'];
        $this->totalExpenses = $summary['expenses'];
        $this->profitLoss = $summary['net_profit'];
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
