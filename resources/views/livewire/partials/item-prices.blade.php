{{-- Sell prices of an item without sizes (items with sizes have them per size, below) --}}
@unless ($sizes)
    @foreach (array_keys(\App\Support\ItemSizes::LEVELS) as $level)
        @php $field = $level . '_price'; $label = \App\Support\ItemSizes::label($level); @endphp
        <div class="sm:col-span-2">
            <label for="{{ $prefix }}{{ $field }}" class="block text-sm font-medium leading-6 text-gray-900">
                {{ $label }}
                @if ($level !== 'retail')<span class="font-normal text-gray-500">— {{ __('optional') }}</span>@endif
            </label>
            <div class="mt-2">
                <input type="number" min="0" step="0.01" wire:model="{{ $field }}" id="{{ $prefix }}{{ $field }}"
                       class="block w-full rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 placeholder:text-gray-400 focus:ring-2 focus:ring-inset focus:ring-indigo-600 sm:text-sm sm:leading-6">
                @error($field) <span class="text-red-600 text-sm mt-2">{{ $message }}</span> @enderror
            </div>
        </div>
    @endforeach
@endunless
