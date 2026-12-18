@if ($buyerSearchResults && $buyerSearchField === $field)
    <div class="absolute z-50 mt-1 max-h-60 w-full overflow-auto rounded-md border border-gray-200 bg-white shadow-lg">
        @foreach ($buyerSearchResults as $buyer)
            <button type="button" wire:click="selectBuyer({{ $buyer['id'] }})" class="block w-full px-4 py-2 text-left text-sm text-gray-700 hover:bg-indigo-50 focus:bg-indigo-50 focus:outline-none">
                {{ $buyer['name'] }} — {{ $buyer['phone'] }}
            </button>
        @endforeach
    </div>
@endif
