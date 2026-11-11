{{-- Sizes of an item, in the item's create / edit form: size, buy price, sell price, quantity --}}
<div class="sm:col-span-6">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <div>
            <p class="block text-sm font-medium leading-6 text-gray-900">{{ __('Sizes') }}</p>
            <p class="text-xs text-gray-500">{{ __('Each size has its own buy price, sell price and quantity. Leave empty for an item without sizes.') }}</p>
            @if ($priceUnits->count() > 1)
                <p class="text-xs text-gray-500">{{ __('One sell price for each price level (unit), e.g. retail and wholesale. When selling, pick the level.') }}</p>
            @endif
        </div>
        <button type="button" wire:click="addSize"
                class="rounded-md bg-white px-3 py-1.5 text-sm font-semibold text-indigo-700 shadow-sm ring-1 ring-inset ring-indigo-200 hover:bg-indigo-50">
            + {{ __('Add size') }}
        </button>
    </div>

    @if ($sizes)
        <div class="mt-3 overflow-x-auto rounded-md ring-1 ring-gray-200">
            <table class="min-w-full divide-y divide-gray-200 text-sm">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-2 py-2 text-left font-semibold text-gray-900">{{ __('Size') }}</th>
                        <th class="px-2 py-2 text-right font-semibold text-gray-900">{{ __('Buy price') }}</th>
                        @forelse ($priceUnits as $u)
                            <th class="px-2 py-2 text-right font-semibold text-gray-900">
                                @if ($priceUnits->count() > 1)
                                    {{ __('Price') }} <span class="font-normal text-gray-500">/ {{ $u->name }}</span>
                                @else
                                    {{ __('Sell price') }}
                                @endif
                            </th>
                        @empty
                            <th class="px-2 py-2 text-right font-semibold text-gray-900">{{ __('Sell price') }}</th>
                        @endforelse
                        <th class="px-2 py-2 text-right font-semibold text-gray-900">{{ __('Quantity') }}</th>
                        <th class="px-2 py-2"><span class="sr-only">{{ __('Remove') }}</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 bg-white">
                    @foreach ($sizes as $i => $row)
                        <tr wire:key="size-row-{{ $row['id'] ?? 'new' }}-{{ $i }}">
                            <td class="px-2 py-2 align-top">
                                <input type="text" wire:model="sizes.{{ $i }}.size" maxlength="50" placeholder="{{ __('e.g. M, 32, Free') }}"
                                       x-on:keydown.enter.prevent
                                       class="w-28 rounded-md border-0 py-1 text-sm font-semibold text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 focus:ring-2 focus:ring-indigo-600">
                                @if (! empty($row['color']))<span class="ml-1 text-xs text-gray-500">{{ $row['color'] }}</span>@endif
                                @error("sizes.$i.size") <span class="block text-xs text-red-600">{{ $message }}</span> @enderror
                            </td>
                            <td class="px-2 py-2 text-right align-top">
                                <input type="number" min="0" step="0.01" wire:model="sizes.{{ $i }}.cost" placeholder="{{ $each_price !== '' && $each_price !== null ? number_format((float) $each_price) : '' }}"
                                       class="w-28 rounded-md border-0 py-1 text-right text-sm shadow-sm ring-1 ring-inset ring-gray-300 focus:ring-2 focus:ring-indigo-600">
                                @error("sizes.$i.cost") <span class="block text-xs text-red-600">{{ $message }}</span> @enderror
                            </td>
                            @foreach (array_keys($row['prices'] ?? []) as $unitId)
                                <td class="px-2 py-2 text-right align-top">
                                    <input type="number" min="0" step="0.01" wire:model="sizes.{{ $i }}.prices.{{ $unitId }}"
                                           class="w-28 rounded-md border-0 py-1 text-right text-sm shadow-sm ring-1 ring-inset ring-gray-300 focus:ring-2 focus:ring-indigo-600">
                                    @error("sizes.$i.prices.$unitId") <span class="block text-xs text-red-600">{{ $message }}</span> @enderror
                                    @if ($loop->first)
                                        @error("sizes.$i.prices") <span class="block text-xs text-red-600">{{ $message }}</span> @enderror
                                    @endif
                                </td>
                            @endforeach
                            <td class="px-2 py-2 text-right align-top">
                                <input type="number" min="0" step="1" wire:model.live.debounce.400ms="sizes.{{ $i }}.stock"
                                       class="w-20 rounded-md border-0 py-1 text-right text-sm font-semibold shadow-sm ring-1 ring-inset {{ $row['id'] && (int) $row['stock'] !== (int) $row['stock_saved'] ? 'ring-amber-400 bg-amber-50' : 'ring-gray-300' }} focus:ring-2 focus:ring-indigo-600">
                                @error("sizes.$i.stock") <span class="block text-xs text-red-600">{{ $message }}</span> @enderror
                            </td>
                            <td class="px-2 py-2 text-right align-top">
                                <button type="button" wire:click="removeSize({{ $i }})" title="{{ __('Remove') }}"
                                        class="rounded px-2 py-1 text-xs font-semibold text-red-600 hover:bg-red-50">&times;</button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <p class="mt-1 text-xs text-gray-500">{{ __('Empty buy price = the item\'s Original Price. Changing a quantity is saved in the item\'s log as stock in / out.') }}</p>
    @endif
    @error('sizes') <span class="mt-1 block text-sm text-red-600">{{ $message }}</span> @enderror
</div>
