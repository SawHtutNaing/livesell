@if (! empty($item['item_id']))
    <div class="mt-2 flex flex-wrap gap-2" role="group" aria-label="{{ __('Unit') }}">
        @foreach ($item['availableUnits'] as $choice)
            <button type="button" wire:click="selectItemUnit({{ $index }}, {{ $choice['unit_id'] }})"
                class="rounded-md px-3 py-1.5 text-sm ring-1 ring-inset {{ (int) $item['unit_id'] === (int) $choice['unit_id'] ? 'bg-indigo-600 text-white ring-indigo-600' : 'bg-white text-gray-800 ring-gray-300' }}">
                {{ $choice['unit_name'] }} ({{ $choice['stock'] }})
            </button>
        @endforeach
    </div>
    @error('invoiceItems.'.$index.'.unit_id') <span class="text-red-600 text-xs">{{ $message }}</span> @enderror
@endif
