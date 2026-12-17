@include('partials.item-reference-prices', ['prices' => $item['reference_prices'] ?? []])
<button type="button" wire:click="$dispatch('open-item-history', { itemId: {{ $item['item_id'] }} })" class="mt-2 inline-flex items-center gap-1.5 rounded-md bg-indigo-50 px-2.5 py-1.5 text-xs font-semibold text-indigo-700 transition hover:bg-indigo-100 focus:outline-none focus:ring-2 focus:ring-indigo-500">
    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 11a9 9 0 1 1 2.6 7M3 4v7h7M12 7v5l3 2"/></svg>
    {{ __('History') }}
</button>
