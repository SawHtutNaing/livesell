<div>
    {{-- ═══════════════════════════════════════════════
         MONTHLY EXPENSE CHART  (same pattern as dashboard)
    ═══════════════════════════════════════════════ --}}


    {{-- ═══════════════════════════════════════════════
         MONTH-OVER-MONTH COMPARISON TABLE
    ═══════════════════════════════════════════════ --}}
    <div class="mt-8 p-6 bg-white rounded-lg shadow-md">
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
                                    <span class="text-xs text-gray-400">MMK</span>
                                </td>
                                <td class="px-4 py-3 text-right text-gray-600">
                                    {{ number_format($row['curr']) }}
                                    <span class="text-xs text-gray-400">MMK</span>
                                </td>
                                <td class="px-4 py-3 text-right font-medium
                                    {{ $row['change'] > 0 ? 'text-green-600' : ($row['change'] < 0 ? 'text-red-600' : 'text-gray-500') }}">
                                    @if($row['change'] > 0)
                                        ▲ +{{ number_format($row['change']) }}
                                    @elseif($row['change'] < 0)
                                        ▼ {{ number_format($row['change']) }}
                                    @else
                                        +0
                                    @endif
                                    <span class="text-xs opacity-70">MMK</span>
                                </td>
                                <td class="px-4 py-3 text-right font-semibold">
                                    @if($row['is_new'])
                                        <span class="text-green-600 font-bold">New</span>
                                    @elseif($row['pct_change'] > 0)
                                        <span class="text-green-600">{{ $row['pct_change'] }}%</span>
                                    @elseif($row['pct_change'] < 0)
                                        <span class="text-red-600">{{ $row['pct_change'] }}%</span>
                                    @else
                                        <span class="text-gray-500">0%</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <p class="text-gray-500 text-sm">{{ __('No data found for selected months.') }}</p>
        @endif
    </div>
      <div class="mt-8 p-6 bg-white rounded-lg shadow-md">
        <h3 class="text-lg font-semibold text-gray-900 mb-4">
            📊 {{ __('Monthly Expense Trend') }}
        </h3>
        <canvas id="expenseChart"></canvas>
    </div>
</div>

@push('scripts')
<script>
    document.addEventListener('livewire:initialized', () => {
        // ── Build the expense chart (same pattern as your dashboard chart) ──
        const ctx = document.getElementById('expenseChart').getContext('2d');
        const expenseChart = new Chart(ctx, {
            type: 'bar',
            data: {
                labels: @json($chartLabels),
                datasets: [{
                    label: 'Total Expense',
                    data: @json($chartData).map(Number),
                    borderColor: 'rgb(239, 68, 68)',
                    backgroundColor: 'rgba(239, 68, 68, 0.2)',
                    borderWidth: 2,
                    borderRadius: 4,
                    fill: true,
                    tension: 0.1
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    title: {
                        display: true,
                        text: 'Monthly Expense Trend'
                    },
                    tooltip: {
                        callbacks: {
                            label: ctx => 'MMK ' + ctx.parsed.y.toLocaleString()
                        }
                    }
                },
                scales: {
                    x: { title: { display: true, text: 'Month' } },
                    y: {
                        title: { display: true, text: 'Amount (MMK)' },
                        beginAtZero: true,
                        ticks: {
                            callback: value => 'MMK ' + value.toLocaleString()
                        }
                    }
                }
            }
        });

        // ── Re-draw chart when Livewire updates the page ──
        // (same lifecycle hook pattern you use in dashboard)
        Livewire.on('chartDataUpdated', () => {
            expenseChart.data.labels  = @json($chartLabels);
            expenseChart.data.datasets[0].data = @json($chartData).map(Number);
            expenseChart.update();
        });
    });
</script>
@endpush
