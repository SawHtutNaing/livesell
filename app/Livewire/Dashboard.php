<?php

namespace App\Livewire;

use Livewire\Component;
use App\Models\Setting;
use App\Models\Invoice;
use Carbon\Carbon;

class Dashboard extends Component
{
    public $thisMonthTarget;
    public $thisMonthTotalSellQuantity;
    public $targetLeft; // New public property

    public function mount()
    {
        $this->loadDashboardData();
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
            ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
            ->with('items.item.unit') // Eager load necessary relationships
            ->get()
            ->sum(function ($invoice) {
                return $invoice->items->sum(function ($item) {
                    // Ensure item and unit exist to prevent errors
                    $unitCount = $item->item->unit->count ?? 1; // Default to 1 if unit is missing
                    return $item->quantity * $unitCount;
                });
            });

        // Calculate Target Left
        $this->targetLeft = $this->thisMonthTarget - $this->thisMonthTotalSellQuantity;
    }
}
