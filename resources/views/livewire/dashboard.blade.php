<div class="space-y-6">
    <x-slot name="header">
        <h1>{{ __('Dashboard') }}</h1>
    </x-slot>

    <div class="flex flex-wrap items-center justify-between gap-3">
        <p class="text-sm text-gray-500">{{ __('This month') }} <span class="mx-2 text-gray-300">/</span><time datetime="{{ now()->format('Y-m') }}" class="font-medium text-gray-700">{{ now()->translatedFormat('F Y') }}</time></p>
        @can('invoices.create')
            <a href="{{ route('invoices.create') }}" wire:navigate class="cc-button-primary">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                {{ __('Create Invoice') }}
            </a>
        @endcan
    </div>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
        <section class="cc-stat" aria-label="{{ __('Revenue') }}">
            <div class="flex items-center justify-between gap-3">
                <h2 class="font-sans text-sm font-medium text-gray-500">{{ __('Revenue') }}</h2>
                <svg class="h-5 w-5 text-blue-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="3"/><path d="M3 10h18m-13 5h4"/></svg>
            </div>
            <p class="cc-stat-value">{{ number_format($chartRevenueData[count($chartRevenueData) - 1] ?? 0) }}<span class="ml-2 font-sans text-sm font-normal text-gray-400">{{ $settings->currency ?: 'Ks' }}</span></p>
        </section>
        <section class="cc-stat" aria-label="{{ __('Profit/Loss') }}">
            <div class="flex items-center justify-between gap-3">
                <h2 class="font-sans text-sm font-medium text-gray-500">{{ __('Profit/Loss') }}</h2>
                <svg class="h-5 w-5 text-blue-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path d="M4 19h16M7 15V9m5 6V5m5 10v-4" stroke-linecap="round"/></svg>
            </div>
            <p class="cc-stat-value {{ ($chartProfitLossData[count($chartProfitLossData) - 1] ?? 0) < 0 ? 'text-red-600' : '' }}">{{ number_format($chartProfitLossData[count($chartProfitLossData) - 1] ?? 0) }}<span class="ml-2 font-sans text-sm font-normal text-gray-400">{{ $settings->currency ?: 'Ks' }}</span></p>
        </section>
        <section class="cc-stat sm:col-span-2 xl:col-span-1" aria-label="{{ __('Low stock') }}">
            <div class="flex items-center justify-between gap-3">
                <h2 class="font-sans text-sm font-medium text-gray-500">{{ __('Low stock') }}</h2>
                <svg class="h-5 w-5 {{ $lowStockCount > 0 ? 'text-orange-400' : 'text-gray-400' }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path d="m12 3 9 5v8l-9 5-9-5V8l9-5Zm0 9 9-4m-9 4L3 8m9 4v9"/></svg>
            </div>
            <div class="flex items-end justify-between gap-4">
                <p class="cc-stat-value">{{ number_format($lowStockCount) }}</p>
                @can('items.list')
                    <a href="{{ route('items', ['low' => 1]) }}" wire:navigate class="rounded text-sm font-medium text-blue-600 hover:text-blue-700">{{ __('See all') }}</a>
                @endcan
            </div>
        </section>
    </div>

    <section class="cc-panel p-4 sm:p-6">
        <div class="mb-6 flex flex-wrap items-start justify-between gap-3">
            <h2 class="text-lg font-semibold text-gray-900">{{ __('Monthly Revenue & Profit/Loss') }}</h2>
            <p class="text-xs text-gray-500">{{ $chartLabels[0] ?? '' }} – {{ $chartLabels[count($chartLabels) - 1] ?? '' }}</p>
        </div>
        <div wire:ignore class="h-72 sm:h-80"
             x-data="{
                chart: null,
                init() {
                    const draw = () => {
                        if (!window.Chart) return setTimeout(draw, 50);
                        this.chart?.destroy();
                        this.chart = new window.Chart(this.$refs.canvas, {
                            type: 'line',
                            data: {
                                labels: @js($chartLabels),
                                datasets: [
                                    { label: @js(__('Revenue')), data: @js($chartRevenueData).map(Number), borderColor: '#3B82F6', backgroundColor: 'rgba(59, 130, 246, 0.06)', fill: true, tension: .35, borderWidth: 2, pointRadius: 2, pointHoverRadius: 5 },
                                    { label: @js(__('Profit/Loss')), data: @js($chartProfitLossData).map(Number), borderColor: '#22C55E', backgroundColor: 'rgba(34, 197, 94, 0.04)', fill: true, tension: .35, borderWidth: 2, pointRadius: 2, pointHoverRadius: 5 },
                                ],
                            },
                            options: {
                                responsive: true,
                                maintainAspectRatio: false,
                                animation: false,
                                interaction: { mode: 'index', intersect: false },
                                plugins: { legend: { position: 'bottom', labels: { usePointStyle: true, boxWidth: 6, boxHeight: 6, padding: 24 } } },
                                scales: {
                                    x: { grid: { display: false }, border: { display: false }, ticks: { maxTicksLimit: 6, maxRotation: 0 } },
                                    y: { beginAtZero: true, border: { display: false }, ticks: { maxTicksLimit: 5, callback: value => Number(value).toLocaleString(undefined, { notation: 'compact' }) } },
                                },
                            },
                        });
                    };
                    draw();
                },
                destroy() { this.chart?.destroy(); },
             }">
            <canvas x-ref="canvas" role="img" aria-label="{{ __('Monthly Revenue & Profit/Loss') }}"></canvas>
        </div>
    </section>

    @if ($lowStockCount > 0)
        <section class="cc-panel overflow-hidden">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-100 px-5 py-4">
                <h2 class="text-base font-semibold text-gray-900">{{ __('Low stock') }}</h2>
                <span class="rounded-lg bg-orange-50 px-2.5 py-1 text-xs font-medium text-orange-700">{{ number_format($lowStockCount) }}</span>
            </div>
            <ul class="grid divide-y divide-gray-100 md:grid-cols-2 md:divide-y-0 xl:grid-cols-3">
                @foreach ($lowStockItems as $low)
                    <li class="flex items-center justify-between gap-4 px-5 py-4">
                        <div class="min-w-0">
                            <p class="truncate text-sm font-medium text-gray-900">{{ $low->name }}</p>
                            <p class="mt-1 font-mono text-xs text-gray-400">{{ $low->code }}</p>
                        </div>
                        <div class="shrink-0 text-right">
                            <p class="text-sm font-semibold {{ $low->left_stock <= 0 ? 'text-red-600' : 'text-amber-700' }}">{{ $low->left_stock <= 0 ? __('Out of stock') : __(':n left', ['n' => number_format($low->left_stock)]) }}</p>
                            <p class="mt-1 text-xs text-gray-400">{{ __('alert at :n', ['n' => number_format($low->low_stock_alert)]) }}</p>
                        </div>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    @can('manage-users')
        <details class="cc-panel px-5 py-4">
            <summary class="cursor-pointer text-sm font-medium text-gray-500">{{ __('Data management') }}</summary>
            @php($resetMessage = __("Delete all of this shop's items, invoices and records? This cannot be undone."))
            <form action="{{ route('database.reset') }}" method="POST" class="mt-4">
                @csrf
                <button type="submit" class="cc-button border border-red-200 bg-white text-red-600 hover:bg-red-50"
                        onclick="return confirm(@js($resetMessage))">
                    {{ __('Reset Shop Data') }}
                </button>
            </form>
        </details>
    @endcan
</div>
