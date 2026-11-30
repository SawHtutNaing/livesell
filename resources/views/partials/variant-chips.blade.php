{{-- Size / colour picker for an invoice line ($item = the line, $index = its position) --}}
@if (! empty($item['variants']))
    <div class="mt-2 flex flex-wrap gap-1.5" role="group" aria-label="{{ __('Size / Colour') }}">
        @foreach ($item['variants'] as $v)
            @php $picked = (int) ($item['item_variant_id'] ?? 0) === (int) $v['id']; $empty = $v['stock'] < 1 && ! $picked; @endphp
            <button type="button" wire:click="selectVariant({{ $index }}, {{ $v['id'] }})" @disabled($empty)
                    class="cc-filter-chip min-h-8 rounded-md px-3 py-1 text-sm ring-1 ring-inset {{ $picked ? 'bg-indigo-600 text-white ring-indigo-600' : ($empty ? 'bg-gray-50 text-gray-300 ring-gray-200 line-through' : 'bg-white text-gray-800 ring-gray-300 hover:bg-indigo-50') }}">
                {{ $v['label'] }} <span class="{{ $picked ? 'text-indigo-100' : 'text-gray-400' }}">({{ $v['stock'] }})</span>
            </button>
        @endforeach
    </div>
    @error('invoiceItems.'.$index.'.item_variant_id') <span class="text-red-600 text-xs mt-1 block">{{ $message }}</span> @enderror
@endif
