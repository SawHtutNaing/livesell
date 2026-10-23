<?php

namespace App\Livewire;

use App\Support\Permissions;
use App\Support\Tenancy;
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
        // Login always lands here; send users without dashboard access to a page they can open
        $user = auth()->user();
        if (! $user->isSuperAdmin() && ! Permissions::allows($user, 'dashboard.list')) {
            $home = Permissions::homeRoute($user);
            abort_unless($home, 403);

            $this->redirectRoute($home, navigate: true);
            return;
        }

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
// Pieces sold this month, minus pieces refunded this month
$this->thisMonthTotalSellQuantity = DB::table('invoice_items')
    ->join('invoices', 'invoice_items.invoice_id', '=', 'invoices.id')
    ->join('units', 'invoice_items.unit_id', '=', 'units.id')
    ->where('invoices.tenant_id', Tenancy::id())
    ->whereIn('invoices.invoice_type', ['sell', 'return'])
    ->whereBetween('invoices.received_date', [$startOfMonth, $endOfMonth])
    ->sum(DB::raw("CASE WHEN invoices.invoice_type = 'return' THEN -1 ELSE 1 END * invoice_items.quantity * units.count"));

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

            // Revenue for the month = sales minus money refunded in the month
            $totalRevenue = (float) Invoice::whereBetween('received_date', [$startOfMonth, $endOfMonth])
                                    ->where('invoice_type', 'sell')
                                    ->sum('net_total')
                          - (float) Invoice::whereBetween('received_date', [$startOfMonth, $endOfMonth])
                                    ->where('invoice_type', 'return')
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
