<?php

namespace App\Livewire;

use App\Support\Permissions;
use App\Support\Profit;
use App\Support\Tenancy;
use Livewire\Component;
use App\Models\Setting;
use App\Models\Invoice;
use App\Models\Item;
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
        $lowStock = Item::query()->lowStock();

        return view('livewire.dashboard', [
            'lowStockCount' => (clone $lowStock)->count(),
            // Emptiest first: out of stock, then the furthest below their alert
            'lowStockItems' => $lowStock->orderBy('left_stock')->orderByRaw('low_stock_alert - left_stock desc')->limit(9)->get(['id', 'name', 'code', 'left_stock', 'low_stock_alert']),
        ]);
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

            // Revenue = sales minus refunds; profit also takes off the cost of what was sold and expenses
            $summary = Profit::summary($startOfMonth, $endOfMonth);
            $totalRevenue = $summary['net_sales'];
            $profitLoss = $summary['net_profit'];

            $months->push($monthLabel);
            $revenueData->push($totalRevenue);
            $profitLossData->push($profitLoss);
        }

        $this->chartLabels = $months->toArray();
        $this->chartRevenueData = $revenueData->toArray();
        $this->chartProfitLossData = $profitLossData->toArray();
    }
}
