<div>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Dashboard') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">
                    {{-- You're logged in! --}}
                    {{-- Items at or below their low stock alert --}}
                    @if ($lowStockCount > 0)
                        <div class="mb-4 rounded-lg bg-red-50 p-4 ring-1 ring-red-200">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <p class="text-sm font-semibold text-red-900">
                                    <svg class="inline h-5 w-5 -mt-0.5 mr-1 text-red-600" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M8.485 2.495c.673-1.167 2.357-1.167 3.03 0l6.28 10.875c.673 1.167-.17 2.625-1.516 2.625H3.72c-1.347 0-2.189-1.458-1.515-2.625L8.485 2.495zM10 6a.75.75 0 01.75.75v3.5a.75.75 0 01-1.5 0v-3.5A.75.75 0 0110 6zm0 9a1 1 0 100-2 1 1 0 000 2z" clip-rule="evenodd"/></svg>
                                    {{ __('Low stock') }}
                                    <span class="ml-1 rounded-full bg-red-600 px-2 py-0.5 text-xs font-bold text-white">{{ $lowStockCount }}</span>
                                </p>
                                @can('items.list')
                                    <a href="{{ route('items', ['low' => 1]) }}" wire:navigate class="text-sm font-semibold text-red-700 hover:text-red-900">{{ __('See all →') }}</a>
                                @endcan
                            </div>
                            <ul class="mt-3 grid grid-cols-1 gap-2 sm:grid-cols-2 lg:grid-cols-3">
                                @foreach ($lowStockItems as $low)
                                    <li class="flex items-center justify-between rounded-md bg-white px-3 py-2 text-sm ring-1 ring-red-100">
                                        <span class="min-w-0 truncate">
                                            <span class="font-medium text-gray-900">{{ $low->name }}</span>
                                            <span class="text-xs text-gray-500">{{ $low->code }}</span>
                                        </span>
                                        <span class="ml-2 shrink-0 text-right">
                                            <span class="font-bold {{ $low->left_stock <= 0 ? 'text-red-700' : 'text-red-600' }}">{{ $low->left_stock <= 0 ? __('Out of stock') : __(':n left', ['n' => number_format($low->left_stock)]) }}</span>
                                            <span class="block text-[11px] text-gray-500">{{ __('alert at :n', ['n' => number_format($low->low_stock_alert)]) }}</span>
                                        </span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endif


                    <div class="mt-8 p-6 bg-white rounded-lg shadow-md">
                        <h3 class="text-lg font-semibold text-gray-900 mb-4">{{ __('Monthly Revenue & Profit/Loss') }}</h3>
                        {{-- Drawn by Alpine so it also renders after wire:navigate, not only on a full page load --}}
                        <div wire:ignore
                             x-data="{
                                chart: null,
                                init() {
                                    const draw = () => {
                                        if (! window.Chart) { return setTimeout(draw, 50); }
                                        this.chart?.destroy();
                                        this.chart = new window.Chart(this.$refs.canvas, {
                                            type: 'line',
                                            data: {
                                                labels: @js($chartLabels),
                                                datasets: [
                                                    { label: @js(__('Revenue')), data: @js($chartRevenueData).map(Number), borderColor: 'rgb(75, 192, 192)', backgroundColor: 'rgba(75, 192, 192, 0.2)', fill: true, tension: 0.1 },
                                                    { label: @js(__('Profit/Loss')), data: @js($chartProfitLossData).map(Number), borderColor: 'rgb(255, 99, 132)', backgroundColor: 'rgba(255, 99, 132, 0.2)', fill: true, tension: 0.1 },
                                                ],
                                            },
                                            options: {
                                                responsive: true,
                                                animation: false, // an animation still running after wire:navigate draws on a removed canvas
                                                plugins: { title: { display: true, text: @js(__('Monthly Revenue and Profit/Loss Trend')) } },
                                                scales: {
                                                    x: { title: { display: true, text: @js(__('Month')) } },
                                                    y: { title: { display: true, text: @js(__('Amount')) }, beginAtZero: true },
                                                },
                                            },
                                        });
                                    };
                                    draw();
                                },
                                destroy() { this.chart?.destroy(); },
                             }">
                            <canvas x-ref="canvas"></canvas>
                        </div>
                    </div>

                    <div class="mt-4 flex flex-wrap gap-4">
                        @can('manage-users')
                            <form action="{{ route('database.reset') }}" method="POST" class="inline-block">
                                @csrf
                                <button type="submit"
                                    class="inline-flex items-center px-4 py-2 bg-red-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-red-500 active:bg-red-700 focus:outline-none focus:border-red-700 focus:ring ring-red-300 disabled:opacity-25 transition ease-in-out duration-150"
                                    onclick="return confirm('Delete all of this shop\'s items, invoices and records? This cannot be undone.');">
                                    {{ __('Reset Shop Data') }}
                                </button>
                            </form>
                        @endcan
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
