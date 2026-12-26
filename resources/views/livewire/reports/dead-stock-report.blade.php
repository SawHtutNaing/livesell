<div>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Dead Stock Report') }}
        </h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            {{-- Filters --}}
            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                    <div>
                        <x-input-label for="deadDays" :value="__('Not sold for')" />
                        <select wire:model.live="days" id="deadDays" class="block mt-1 w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            @foreach (\App\Livewire\Reports\DeadStockReport::PERIODS as $p)
                                <option value="{{ $p }}">{{ __(':n days or more', ['n' => $p]) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <x-input-label for="deadCategory" :value="__('Category')" />
                        <select wire:model.live="categoryId" id="deadCategory" class="block mt-1 w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            <option value="">{{ __('All') }}</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category->id }}">{{ $category->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="min-w-0">
                        <span class="block text-sm font-medium text-gray-700 mb-1">{{ __('Item supplier') }}</span>
                        @include('partials.supplier-filter')
                    </div>
                    <div>
                        <x-input-label for="deadSort" :value="__('Sort by')" />
                        <select wire:model.live="sort" id="deadSort" class="block mt-1 w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            <option value="value">{{ __('Most money tied up') }}</option>
                            <option value="days">{{ __('Longest not sold') }}</option>
                            <option value="stock">{{ __('Most pieces') }}</option>
                        </select>
                    </div>
                    <div>
                        <x-input-label for="deadSearch" :value="__('Search')" />
                        <x-text-input wire:model.live.debounce.300ms="search" id="deadSearch" class="block mt-1 w-full" type="text" placeholder="{{ __('Item name or code') }}" />
                    </div>
                </div>
                <div class="mt-4">
                    <x-secondary-button wire:click="resetFilters">{{ __('Reset Filters') }}</x-secondary-button>
                </div>
            </div>

            {{-- Summary --}}
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="bg-white shadow-sm sm:rounded-lg p-5">
                    <p class="text-sm text-gray-500">{{ __('Items not selling') }}</p>
                    <p class="mt-1 text-2xl font-semibold tabular-nums text-gray-900">{{ number_format($totals->items) }}</p>
                </div>
                <div class="bg-white shadow-sm sm:rounded-lg p-5">
                    <p class="text-sm text-gray-500">{{ __('Pieces on the shelf') }}</p>
                    <p class="mt-1 text-2xl font-semibold tabular-nums text-gray-900">{{ number_format($totals->pieces) }}</p>
                </div>
                <div class="bg-red-50 shadow-sm sm:rounded-lg p-5 ring-1 ring-red-100">
                    <p class="text-sm text-red-800">{{ __('Money tied up (at cost)') }}</p>
                    <p class="mt-1 text-2xl font-semibold tabular-nums text-red-700">{{ number_format($totals->value) }}</p>
                </div>
                <div class="bg-white shadow-sm sm:rounded-lg p-5">
                    <p class="text-sm text-gray-500">{{ __('Never sold') }}</p>
                    <p class="mt-1 text-2xl font-semibold tabular-nums text-gray-900">{{ number_format($totals->never) }}</p>
                </div>
            </div>

            {{-- Items --}}
            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                <div class="flex flex-wrap items-baseline justify-between gap-2">
                    <h3 class="font-semibold text-gray-900">{{ __('Items with no sale in :n days or more', ['n' => $days]) }}</h3>
                    <p class="text-xs text-gray-500">{{ __('Tip: put these on sale, bundle them, or stop re-ordering them.') }}</p>
                </div>

                <div class="mt-3 hidden sm:block overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-3 py-2 text-left font-semibold text-gray-900">{{ __('Item') }}</th>
                                <th class="px-3 py-2 text-left font-semibold text-gray-900">{{ __('Category') }}</th>
                                <th class="px-3 py-2 text-left font-semibold text-gray-900">{{ __('Last sold') }}</th>
                                <th class="px-3 py-2 text-right font-semibold text-gray-900">{{ __('Days') }}</th>
                                <th class="px-3 py-2 text-right font-semibold text-gray-900">{{ __('Pieces left') }}</th>
                                <th class="px-3 py-2 text-right font-semibold text-gray-900">{{ __('Cost each') }}</th>
                                <th class="px-3 py-2 text-right font-semibold text-gray-900">{{ __('Money tied up') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse ($items as $item)
                                <tr wire:key="dead-{{ $item->id }}">
                                    <td class="px-3 py-2 text-gray-900">
                                        @can('items.list')
                                            <a href="{{ route('items.logs', $item->id) }}" wire:navigate class="font-medium hover:text-indigo-700">{{ $item->name }}</a>
                                        @else
                                            <span class="font-medium">{{ $item->name }}</span>
                                        @endcan
                                        <span class="block text-xs text-gray-500">{{ $item->code }} · {{ $item->supplierLabel() }}</span>
                                    </td>
                                    <td class="px-3 py-2 text-gray-600">{{ $item->category->name ?? '—' }}</td>
                                    <td class="px-3 py-2 whitespace-nowrap">
                                        @if ($item->last_sold_at)
                                            <span class="text-gray-700">{{ \Illuminate\Support\Carbon::parse($item->last_sold_at)->format('d M Y') }}</span>
                                        @else
                                            <span class="rounded-full bg-gray-100 px-2 py-0.5 text-xs font-medium text-gray-700">{{ __('Never sold') }}</span>
                                            @if ($item->idle_since)
                                                <span class="block text-xs text-gray-500">{{ __('in stock since') }} {{ \Illuminate\Support\Carbon::parse($item->idle_since)->format('d M Y') }}</span>
                                            @endif
                                        @endif
                                    </td>
                                    <td class="px-3 py-2 text-right tabular-nums font-semibold {{ ($item->idle_days ?? 0) >= 180 ? 'text-red-700' : (($item->idle_days ?? 0) >= 90 ? 'text-amber-700' : 'text-gray-700') }}">{{ $item->idle_days ?? '—' }}</td>
                                    <td class="px-3 py-2 text-right tabular-nums">{{ number_format($item->left_stock) }}</td>
                                    <td class="px-3 py-2 text-right tabular-nums text-gray-600">{{ number_format($item->each_price) }}</td>
                                    <td class="px-3 py-2 text-right tabular-nums font-semibold text-red-700">{{ number_format($item->stock_value) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="7" class="px-3 py-8 text-center text-gray-500">{{ __('Everything in stock has sold in the last :n days.', ['n' => $days]) }} 🎉</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                {{-- Phone --}}
                <ul class="mt-3 sm:hidden divide-y divide-gray-100">
                    @forelse ($items as $item)
                        <li wire:key="dead-m-{{ $item->id }}" class="py-3">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="truncate font-medium text-gray-900">{{ $item->name }}</p>
                                    <p class="text-xs text-gray-500">{{ $item->code }} · {{ $item->category->name ?? '—' }} · {{ $item->supplierLabel() }}</p>
                                    <p class="text-xs text-gray-600 mt-1">
                                        {{ $item->last_sold_at ? __('Last sold :date', ['date' => \Illuminate\Support\Carbon::parse($item->last_sold_at)->format('d M Y')]) : __('Never sold') }}
                                        · {{ __(':n days', ['n' => $item->idle_days ?? '—']) }}
                                    </p>
                                </div>
                                <div class="shrink-0 text-right">
                                    <p class="font-semibold text-red-700 tabular-nums">{{ number_format($item->stock_value) }}</p>
                                    <p class="text-xs text-gray-500">{{ __(':n pcs', ['n' => number_format($item->left_stock)]) }}</p>
                                </div>
                            </div>
                        </li>
                    @empty
                        <li class="py-8 text-center text-gray-500">{{ __('Everything in stock has sold in the last :n days.', ['n' => $days]) }} 🎉</li>
                    @endforelse
                </ul>

                <div class="mt-4">{{ $items->links() }}</div>
            </div>
        </div>
    </div>
</div>
