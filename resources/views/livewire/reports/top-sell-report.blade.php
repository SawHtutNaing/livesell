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
                            <div class="flex items-end">
                                <x-secondary-button wire:click="resetFilters">
                                    {{ __('Reset Filters') }}
                                </x-secondary-button>
                            </div>
                        </div>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="table-auto w-full">
                            <thead>
                                <tr>
                                    <th class="px-4 py-2">{{ __('Item ID') }}</th>
                                    <th class="px-4 py-2">{{ __('Item Name') }}</th>
                                    <th class="px-4 py-2">{{ __('Total Quantity Sold') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($topSellingItems as $item)
                                    <tr>
                                        <td class="border px-4 py-2">{{ $item->item->id }}</td>
                                        <td class="border px-4 py-2">{{ $item->item->name }}</td>
                                        <td class="border px-4 py-2">{{ $item->total_quantity_sold }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td class="border px-4 py-2 text-center" colspan="3">{{ __('No top selling items found for the selected filters.') }}</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
