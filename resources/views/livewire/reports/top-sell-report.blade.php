<div>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Top Selling Items Report') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">
                    <div class="mb-4">
                        <h3 class="font-semibold text-lg mb-2">{{ __('Filters') }}</h3>
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <div>
                                <x-input-label for="startDate" :value="__('Start Date')" />
                                <x-text-input wire:model.live="startDate" id="startDate" class="block mt-1 w-full" type="date" />
                            </div>
                            <div>
                                <x-input-label for="endDate" :value="__('End Date')" />
                                <x-text-input wire:model.live="endDate" id="endDate" class="block mt-1 w-full" type="date" />
                            </div>
                            <div>
                                <x-input-label for="limit" :value="__('Limit (Number of Items)')" />
                                <x-text-input wire:model.live="limit" id="limit" class="block mt-1 w-full" type="number" min="1" />
                            </div>
                            <div>
                                <x-input-label for="search" :value="__('Search Item Name/Code')" />
                                <x-text-input wire:model.live.debounce.300ms="search" id="search" class="block mt-1 w-full" type="text" placeholder="{{ __('Search by item name or code...') }}" />
                            </div>
                            <div class="flex flex-col sm:flex-row items-end space-y-2 sm:space-y-0 sm:space-x-2">
                                <x-secondary-button wire:click="resetFilters">
                                    {{ __('Reset Filters') }}
                                </x-secondary-button>
                                <button wire:click="export" class="rounded-md bg-green-600 px-3 py-2 text-sm font-semibold text-white shadow-sm hover:bg-green-500 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-green-600">{{ __('Export to Excel') }}</button>
                            </div>
                        </div>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="table-auto w-full">
                            <thead>
                                <tr>
                                    <th class="px-4 py-2">{{ __('Item Code') }}</th>
                                    <th class="px-4 py-2">{{ __('Item Name') }}</th>
                                    <th class="px-4 py-2">{{ __('Total Quantity Sold(Based On Unit)') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($topSellingItems as $item)
                                    <tr>
                                        <td class="border px-4 py-2">{{ $item->item->code }}</td>
                                        <td class="border px-4 py-2">{{ $item->item->name }} / {{ $item->unit?->name }}</td>
                                        <td class="border px-4 py-2 text-center">{{ $item->total_quantity_sold }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td class="border px-4 py-2 text-center" colspan="3">{{ __('No top selling items found for the selected filters.') }}</td>
                                    </tr>
                                @endforelse
                            </tbody>
                              @if($topSellingItems->isNotEmpty())
    <tfoot>
        <tr class="bg-gray-100 font-bold">
            <td class="border px-4 py-2 text-right" colspan="2">{{ __('Grand Total') }}</td>
            <td class="border px-4 py-2 text-center">@foreach ($grandTotal as $unitName => $qty)<span class="block">{{ number_format($qty) }} {{ $unitName }}</span>@endforeach</td>
        </tr>
    </tfoot>
    @endif
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
