<div>
    <div class="relative">
        <input
            type="text"
            wire:model.live.debounce.300ms="query"
            wire:keydown.escape="showDropdown = false"
            wire:keydown.tab="showDropdown = false"
            wire:keydown.arrow-up="highlightPrevious"
            wire:keydown.arrow-down="highlightNext"
            wire:keydown.enter="selectHighlighted"
            class="block w-full rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 focus:ring-2 focus:ring-inset focus:ring-indigo-600 sm:text-sm"
            placeholder="{{ __('Search items by name or code...') }}"
        >

        @if($showDropdown && !empty($query))
            <div class="absolute z-10 mt-1 w-full bg-white shadow-lg rounded-md border border-gray-200">
                @if(!empty($results))
                    <ul class="py-1">
                        @foreach($results as $item)
                            <li
                                wire:key="{{ $item['id'] }}"
                                wire:click="selectItem({{ $item['id'] }})"
                                class="px-4 py-2 text-sm text-gray-700 hover:bg-indigo-600 hover:text-white cursor-pointer"
                            >
                                {{ $item['name'] }} ({{ $item['code'] }})
                            </li>
                        @endforeach
                    </ul>
                @else
                    <p class="px-4 py-2 text-sm text-gray-700">{{ __('No results found.') }}</p>
                @endif
            </div>
        @endif
    </div>
</div>
