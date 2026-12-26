<div>
    {{-- ═══════════════════════════════════════════════
         MONTHLY EXPENSE CHART  (same pattern as dashboard)
    ═══════════════════════════════════════════════ --}}


    {{-- ═══════════════════════════════════════════════
         MONTH-OVER-MONTH COMPARISON TABLE
    ═══════════════════════════════════════════════ --}}
    <div class="mt-8 p-3 sm:p-6 bg-white rounded-lg shadow-md break-words">
        <h3 class="text-xl font-bold text-gray-900 mb-1">
             {{ __('Month-over-Month Category Comparison') }}
        </h3>
        <p class="text-sm text-gray-500 mb-4">
            {{ __('Compare expense amounts per category between the previous month and the current month.') }}
        </p>

        {{-- Date pickers --}}
        <div class="flex flex-wrap gap-4 items-end mb-6">
            <div>
                <label class="block text-xs font-medium text-gray-600 mb-1">{{ __('Month From') }}</label>
                <input type="month"
                       wire:model="monthFrom"
                       class="border border-gray-300 rounded-md px-3 py-2 text-sm focus:ring-indigo-500 focus:border-indigo-500" />
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-600 mb-1">{{ __('Month To') }}</label>
                <input type="month"
                       wire:model="monthTo"
                       class="border border-gray-300 rounded-md px-3 py-2 text-sm focus:ring-indigo-500 focus:border-indigo-500" />
            </div>
            <button wire:click="compare"
                    class="px-6 py-2 bg-blue-600 text-white text-sm font-semibold rounded-md hover:bg-blue-700 transition">
                {{ __('Compare') }}
            </button>
            <button wire:click="clear"
                    class="px-6 py-2 bg-white border border-gray-300 text-gray-700 text-sm font-semibold rounded-md hover:bg-gray-50 transition">
                {{ __('Clear') }}
            </button>
        </div>

        {{-- Comparison table --}}
        @if(count($comparisonData) > 0)
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">
                                {{ __('Category') }}
                            </th>
                            <th class="px-4 py-3 text-right text-xs font-semibold text-gray-600 uppercase tracking-wider">
                                {{ __('Prev Month') }}
                            </th>
                            <th class="px-4 py-3 text-right text-xs font-semibold text-gray-600 uppercase tracking-wider">
                                {{ __('Curr Month') }}
                            </th>
                            <th class="px-4 py-3 text-right text-xs font-semibold text-gray-600 uppercase tracking-wider">
                                {{ __('Change') }}
                            </th>
                            <th class="px-4 py-3 text-right text-xs font-semibold text-gray-600 uppercase tracking-wider">
                                {{ __('% Change') }}
                            </th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-100">
                        @foreach($comparisonData as $row)
                            <tr class="hover:bg-gray-50 transition">
                                <td class="px-4 py-3 font-medium text-gray-800">
                                    {{ $row['category'] }}
                                </td>
                                <td class="px-4 py-3 text-right text-gray-600">
                                    {{ number_format($row['prev']) }}
                                    <span class="text-xs text-gray-400">{{ __('MMK') }}</span>
                                </td>
                                <td class="px-4 py-3 text-right text-gray-600">
                                    {{ number_format($row['curr']) }}
                                    <span class="text-xs text-gray-400">{{ __('MMK') }}</span>
                                </td>
                                <td class="px-4 py-3 text-right font-medium
                                    {{ $row['change'] > 0 ? 'text-red-600' : ($row['change'] < 0 ? 'text-green-600' : 'text-gray-500') }}

                                     >
                                    @if($row['change'] > 0)
                                        ▲ +{{ number_format($row['change']) }}
                                    @elseif($row['change'] < 0)
                                        ▼ {{ number_format($row['change']) }}
                                    @else
                                        +0
                                    @endif
                                    <span class="text-xs opacity-70">{{ __('MMK') }}</span>
                                </td>
                                <td class="px-4 py-3 text-right font-semibold">
                                    @if($row['is_new'])
                                        <span class="text-blue-500 font-bold">{{ __('New') }}</span>

                                 @elseif($row['pct_change'] > 0)
                                            <span class="text-red-600">{{ $row['pct_change'] }}%</span>
                                    @elseif($row['pct_change'] < 0)
                                            <span class="text-green-600">{{ $row['pct_change'] }}%</span>
                                    @else
                                        <span class="text-gray-500">0%</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            {{-- ── Totals Summary ── --}}
<div class="mt-6 grid grid-cols-1 sm:grid-cols-3 gap-4">
    {{-- Previous Month Total --}}
    <div class="p-4 bg-gray-50 rounded-lg border border-gray-200">
        <p class="text-xs font-semibold text-gray-500 uppercase tracking-wider mb-1">
            {{ __('Previous Month Total') }}
        </p>
        <p class="text-2xl font-bold text-gray-700">
            {{ number_format(collect($comparisonData)->sum('prev')) }}
            <span class="text-sm font-normal text-gray-400">{{ __('MMK') }}</span>
        </p>
    </div>

    {{-- Current Month Total --}}
    <div class="p-4 bg-blue-50 rounded-lg border border-blue-200">
        <p class="text-xs font-semibold text-blue-500 uppercase tracking-wider mb-1">
            {{ __('Current Month Total') }}
        </p>
        <p class="text-2xl font-bold text-blue-700">
            {{ number_format(collect($comparisonData)->sum('curr')) }}
            <span class="text-sm font-normal text-blue-400">{{ __('MMK') }}</span>
        </p>
    </div>

    {{-- Net Change --}}
    @php
        $totalPrev   = collect($comparisonData)->sum('prev');
        $totalCurr   = collect($comparisonData)->sum('curr');
        $totalChange = $totalCurr - $totalPrev;
        $totalPct    = $totalPrev > 0 ? round(($totalChange / $totalPrev) * 100, 1) : 0;
    @endphp
    <div class="p-4 rounded-lg border
        {{ $totalChange > 0 ? 'bg-red-50 border-red-200' : ($totalChange < 0 ? 'bg-green-50 border-green-200' : 'bg-gray-50 border-gray-200') }}">
        <p class="text-xs font-semibold uppercase tracking-wider mb-1
            {{ $totalChange > 0 ? 'text-red-500' : ($totalChange < 0 ? 'text-green-500' : 'text-gray-500') }}">
            {{ __('Net Change') }}
        </p>
        <p class="text-2xl font-bold
            {{ $totalChange > 0 ? 'text-red-700' : ($totalChange < 0 ? 'text-green-700' : 'text-gray-700') }}">
            {{ $totalChange >= 0 ? '+' : '' }}{{ number_format($totalChange) }}
            <span class="text-sm font-normal opacity-60">{{ __('MMK') }}</span>
        </p>
        <p class="text-sm mt-1
            {{ $totalChange > 0 ? 'text-red-500' : ($totalChange < 0 ? 'text-green-500' : 'text-gray-500') }}">
            {{ $totalChange >= 0 ? '▲' : '▼' }} {{ __(':pct% vs previous month', ['pct' => abs($totalPct)]) }}
        </p>
    </div>
</div>
        @else
            <p class="text-gray-500 text-sm">{{ __('No data found for selected months.') }}</p>
        @endif
    </div>
      <div class="mt-8 p-3 sm:p-6 bg-white rounded-lg shadow-md break-words">
        <h3 class="text-lg font-semibold text-gray-900 mb-4">
            📊 {{ __('Monthly Expense Trend') }}
        </h3>
        {{-- Drawn by Alpine so it also renders after wire:navigate, not only on a full page load --}}
        <div wire:ignore class="relative h-60 sm:h-80 w-full min-w-0"
             x-data="{
                chart: null,
                init() {
                    const draw = () => {
                        if (! window.Chart) { return setTimeout(draw, 50); }
                        this.chart?.destroy();
                        this.chart = new window.Chart(this.$refs.canvas, {
                            type: 'bar',
                            data: {
                                labels: @js($chartLabels),
                                datasets: [{
                                    label: 'Total Expense',
                                    data: @js($chartData).map(Number),
                                    borderColor: 'rgb(239, 68, 68)',
                                    backgroundColor: 'rgba(239, 68, 68, 0.2)',
                                    borderWidth: 2,
                                    borderRadius: 4,
                                }],
                            },
                            options: {
                                responsive: true,
                                maintainAspectRatio: false,
                                animation: false, // an animation still running after wire:navigate draws on a removed canvas
                                plugins: {
                                    title: { display: true, text: 'Monthly Expense Trend' },
                                    tooltip: { callbacks: { label: (c) => 'MMK ' + c.parsed.y.toLocaleString() } },
                                },
                                scales: {
                                    x: { title: { display: true, text: 'Month' } },
                                    y: {
                                        title: { display: true, text: 'Amount (MMK)' },
                                        beginAtZero: true,
                                        ticks: { callback: (v) => 'MMK ' + v.toLocaleString() },
                                    },
                                },
                            },
                        });
                    };
                    draw();
                },
                destroy() { this.chart?.destroy(); },
             }">
            <canvas class="max-w-full" x-ref="canvas"></canvas>
        </div>
    </div>
</div>
