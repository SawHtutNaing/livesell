<?php

namespace App\Livewire;

use Livewire\Component;
use App\Models\Setting;
use App\Models\Invoice;
use App\Models\ExpenseDetail;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class Dashboard extends Component
{
    public $thisMonthTarget;
    public $thisMonthTotalSellQuantity;
    public $targetLeft;

    // New properties for chart data
    public $chartLabels = [];
    public $chartRevenueData = [];
    public $chartProfitLossData = [];

    public function mount()
    {
        $this->loadDashboardData();
        $this->loadChartData();
    }

    public function render()
    {
        return view('livewire.dashboard');
    }

    private function loadDashboardData()
    {
        // Get this month's target from settings
        $settings = Setting::first();
        $this->thisMonthTarget = $settings->this_month_target ?? 0;

        // Calculate this month's total sell quantity
        $startOfMonth = Carbon::now()->startOfMonth();
        $endOfMonth = Carbon::now()->endOfMonth();

        $this->thisMonthTotalSellQuantity = Invoice::where('invoice_type', 'sell')
            ->whereBetween('received_date', [$startOfMonth, $endOfMonth])
            ->with('items.item.unit')
            ->get()
            ->sum(function ($invoice) {
                return $invoice->items->sum(function ($item) {
                    $unitCount = $item->item->unit->count ?? 1;
                    return $item->quantity * $unitCount;
                });
            });

        // Calculate Target Left
        $this->targetLeft = $this->thisMonthTarget - $this->thisMonthTotalSellQuantity;
    }

    private function loadChartData()
    {
        $months = collect([]);
        $revenueData = collect([]);
        $profitLossData = collect([]);

        // Get data for the last 12 months
        for ($i = 11; $i >= 0; $i--) {
            // Create FRESH Carbon instances for each iteration
            $startOfMonth = Carbon::now()->subMonths($i)->startOfMonth();
            $endOfMonth = Carbon::now()->subMonths($i)->endOfMonth();
            $monthLabel = Carbon::now()->subMonths($i)->format('M Y');

            // Calculate total revenue for the month
            $totalRevenue = (float) Invoice::whereBetween('received_date', [$startOfMonth, $endOfMonth])
                                    ->where('invoice_type', 'sell')
                                    ->sum('net_total');

            // Calculate total discounts (representing COGS)
            $totalDiscounts = (float) Invoice::whereBetween('received_date', [$startOfMonth, $endOfMonth])
                                    ->where('invoice_type', 'sell')
                                    ->sum('discount');

            // Calculate total expenses for the month
            $totalExpenses = (float) ExpenseDetail::whereBetween('date', [$startOfMonth, $endOfMonth])
                                            ->sum('amount');

            $profitLoss = $totalRevenue - $totalDiscounts - $totalExpenses;

            $months->push($monthLabel);
            $revenueData->push($totalRevenue);
            $profitLossData->push($profitLoss);
        }

        $this->chartLabels = $months->toArray();
        $this->chartRevenueData = $revenueData->toArray();
        $this->chartProfitLossData = $profitLossData->toArray();
    }
}
