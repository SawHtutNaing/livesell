<div>
    @if ($historyItemId !== null)
        <div x-data="{ previousFocus: document.activeElement, previousOverflow: document.body.style.overflow, init() { document.body.style.overflow = 'hidden'; }, destroy() { document.body.style.overflow = this.previousOverflow; } }"
             x-init="$nextTick(() => $refs.closeButton.focus())"
             @keydown.escape.window.prevent.stop="$wire.close().then(() => previousFocus?.focus())"
             @keydown.tab="const buttons = [...$el.querySelectorAll('button, select, [tabindex]')].filter(el => !el.disabled && el.offsetParent !== null); if ($event.shiftKey && document.activeElement === buttons[0]) { $event.preventDefault(); buttons.at(-1)?.focus(); } else if (!$event.shiftKey && document.activeElement === buttons.at(-1)) { $event.preventDefault(); buttons[0]?.focus(); }"
             class="fixed inset-0 z-[70] flex items-center justify-center p-3 sm:p-6"
             role="dialog" aria-modal="true" aria-labelledby="item-history-title">
            <div class="absolute inset-0 bg-gray-900/50" @click="$wire.close().then(() => previousFocus?.focus())" aria-hidden="true"></div>
            <section class="relative flex w-full max-w-3xl flex-col overflow-hidden rounded-xl bg-white shadow-xl" style="max-height: 90dvh;">
                <header class="flex items-start justify-between gap-4 border-b border-gray-200 px-4 py-4 sm:px-6">
                    <div class="min-w-0">
                        <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">{{ __('Item history') }}</p>
                        <h2 id="item-history-title" class="mt-1 break-words text-lg font-semibold text-gray-900">{{ $itemName }}</h2>
                    </div>
                    <button type="button" x-ref="closeButton" @click="$wire.close().then(() => previousFocus?.focus())" aria-label="{{ __('Close history') }}" class="shrink-0 rounded-md p-2 text-gray-500 hover:bg-gray-100 focus:ring-2 focus:ring-indigo-500">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" d="m6 6 12 12M18 6 6 18"/></svg>
                    </button>
                </header>
                <div class="px-4 pb-3 sm:px-6">
                    @include('partials.item-reference-prices', ['prices' => $referencePrices])
                </div>
                <div role="tablist" aria-label="{{ __('History type') }}" class="flex gap-2 border-b border-gray-200 px-4 py-3 sm:px-6">
                    @foreach (['purchase' => 'Purchase', 'sell' => 'Sell'] as $key => $label)
                        <button id="history-tab-{{ $key }}" type="button" role="tab" aria-controls="item-history-panel" aria-selected="{{ $tab === $key ? 'true' : 'false' }}" wire:click="switchTab('{{ $key }}')" wire:loading.attr="disabled" wire:target="loadMore,switchTab" class="rounded-lg px-5 py-2 text-sm font-semibold transition {{ $tab === $key ? 'bg-indigo-600 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' }}">
                            {{ __($label) }}
                        </button>
                    @endforeach
                </div>
                @if ($tab === 'purchase')
                    <div class="px-4 py-2 sm:px-6 sm:w-64">
                        @include('partials.supplier-filter')
                    </div>
                @endif
                <div id="item-history-panel" role="tabpanel" aria-labelledby="history-tab-{{ $tab }}" tabindex="0"
                     x-data="{ loading: false, resetKey: '' }"
                     x-effect="const key = $wire.historyItemId + ':' + $wire.tab + ':' + $wire.supplierFilter; if (resetKey !== key) { resetKey = key; $el.scrollTop = 0; }"
                     @scroll.debounce.100ms="if ($el.scrollHeight - $el.scrollTop - $el.clientHeight < 120 && !loading && $wire.hasMore) { loading = true; $wire.loadMore().finally(() => loading = false); }"
                     class="min-h-0 overflow-auto overscroll-contain" style="max-height: 60dvh;">
                    <table class="w-full text-sm">
                        <thead class="sticky top-0 z-10 bg-gray-50 text-left text-xs font-semibold text-gray-600">
                            <tr>
                                <th class="whitespace-nowrap px-4 py-3 sm:px-6">{{ __('Quantity') }}</th>
                                <th class="whitespace-nowrap px-4 py-3">{{ $tab === 'purchase' ? __('Buy price (per item)') : __('Sell price (per item)') }}</th>
                                @if ($tab === 'purchase')
                                    <th class="whitespace-nowrap px-4 py-3">{{ __('Supplier') }}</th>
                                    <th class="whitespace-nowrap px-4 py-3">{{ __('Baht exchange rate') }}<span class="block font-normal">1 THB = MMK</span></th>
                                @endif
                                <th class="whitespace-nowrap px-4 py-3 sm:pr-6">{{ __('Date') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse ($rows as $row)
                                <tr wire:key="history-{{ $historyItemId }}-{{ $tab }}-{{ $row['id'] }}">
                                    <td class="px-4 py-3 font-medium text-gray-900 sm:px-6">{{ number_format($row['quantity']) }}</td>
                                    <td class="whitespace-nowrap px-4 py-3 text-gray-700">{{ number_format($row['price'], 2) }}</td>
                                    @if ($tab === 'purchase')
                                        <td class="min-w-[140px] break-words px-4 py-3 text-gray-700">{{ $row['supplier_name'] ?? __('Unknown supplier') }}</td>
                                        <td class="whitespace-nowrap px-4 py-3 text-gray-700">{{ $row['baht_exchange_rate'] !== null ? rtrim(rtrim(number_format((float) $row['baht_exchange_rate'], 6), '0'), '.') : '—' }}</td>
                                    @endif
                                    <td class="whitespace-nowrap px-4 py-3 text-gray-500 sm:pr-6">{{ $row['date'] }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="{{ $tab === 'purchase' ? 5 : 3 }}" class="px-4 py-12 text-center text-gray-500">{{ __('No history yet.') }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                    <div class="border-t border-gray-100 px-4 py-3 text-center text-xs text-gray-500" aria-live="polite">
                        <span wire:loading wire:target="loadMore,switchTab">{{ __('Loading history…') }}</span>
                        <span wire:loading.remove wire:target="loadMore,switchTab">
                            @if ($hasMore)
                                <button type="button" @click="if (!loading && $wire.hasMore) { loading = true; $wire.loadMore().finally(() => loading = false); }" class="rounded-md px-4 py-2 font-semibold text-indigo-600 hover:bg-indigo-50">{{ __('Load more') }}</button>
                            @elseif ($rows)
                                {{ __('All history loaded.') }}
                            @endif
                        </span>
                    </div>
                </div>
            </section>
        </div>
    @endif
</div>
