<?php

namespace App\Livewire;

use App\Models\ExpenseDetail;
use Livewire\Component;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class ExpenseReport extends Component
{
    public string $monthFrom = '';
    public string $monthTo = '';

    // Chart data (passed to JS via $chartLabels etc, just like your dashboard)
    public array $chartLabels = [];
    public array $chartData = [];

    public function mount(): void
    {
        $this->monthFrom = Carbon::now()->subMonth()->format('Y-m');
        $this->monthTo   = Carbon::now()->format('Y-m');
        $this->loadChartData();
    }

    public function compare(): void
    {
        // Just re-renders; computed in render()
    }

    public function clear(): void
    {
        $this->monthFrom = Carbon::now()->subMonth()->format('Y-m');
        $this->monthTo   = Carbon::now()->format('Y-m');
    }

    // ── Chart: total expense per month for last 12 months ──────────────────
    public function loadChartData(): void
    {
        $month = DB::connection()->getDriverName() === 'sqlite'
            ? "strftime('%Y-%m', date)"
            : "DATE_FORMAT(date, '%Y-%m')";
        $rows = ExpenseDetail::select(
                DB::raw($month.' as month'),
                DB::raw('SUM(amount) as total')
            )
            ->where('date', '>=', Carbon::now()->subMonths(11)->startOfMonth())
            ->groupBy('month')
            ->orderBy('month')
            ->get();

        $this->chartLabels = $rows->pluck('month')->toArray();
        $this->chartData   = $rows->pluck('total')->map(fn($v) => (float) $v)->toArray();
    }

    // ── Comparison table ────────────────────────────────────────────────────
    public function getComparisonDataProperty(): array
    {
        if (!$this->monthFrom || !$this->monthTo) {
            return [];
        }

        $prevStart = Carbon::parse($this->monthFrom . '-01')->startOfMonth();
        $prevEnd   = $prevStart->copy()->endOfMonth();
        $currStart = Carbon::parse($this->monthTo . '-01')->startOfMonth();
        $currEnd   = $currStart->copy()->endOfMonth();

        $prev = ExpenseDetail::select('expense_group_id', DB::raw('SUM(amount) as total'))
            ->whereBetween('date', [$prevStart, $prevEnd])
            ->groupBy('expense_group_id')
            ->with('expenseGroup')
            ->get()
            ->keyBy('expense_group_id');

        $curr = ExpenseDetail::select('expense_group_id', DB::raw('SUM(amount) as total'))
            ->whereBetween('date', [$currStart, $currEnd])
            ->groupBy('expense_group_id')
            ->with('expenseGroup')
            ->get()
            ->keyBy('expense_group_id');

        // All group IDs that appear in either period
        $allGroupIds = $prev->keys()->merge($curr->keys())->unique();

        $rows = [];
        foreach ($allGroupIds as $groupId) {
            $prevTotal = isset($prev[$groupId]) ? (float) $prev[$groupId]->total : 0;
            $currTotal = isset($curr[$groupId]) ? (float) $curr[$groupId]->total : 0;
            $change    = $currTotal - $prevTotal;

            if ($prevTotal == 0 && $currTotal > 0) {
                $pctChange = null; // "New"
            } elseif ($prevTotal == 0) {
                $pctChange = 0;
            } else {
                $pctChange = round(($change / $prevTotal) * 100, 1);
            }

            // Get category name from whichever side has the record
            $record    = $prev[$groupId] ?? $curr[$groupId];
            $groupName = $record->expenseGroup->name ?? "Group #{$groupId}";

            $rows[] = [
                'category'   => $groupName,
                'prev'       => $prevTotal,
                'curr'       => $currTotal,
                'change'     => $change,
                'pct_change' => $pctChange,
                'is_new'     => $pctChange === null,
            ];
        }

        // Sort alphabetically
        usort($rows, fn($a, $b) => strcmp($a['category'], $b['category']));

        return $rows;
    }

    public function render()
    {
        $this->loadChartData();

        return view('livewire.expense-report', [
            'comparisonData' => $this->comparisonData,
        ]);
    }
}
