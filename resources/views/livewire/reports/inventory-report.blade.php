<div>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Inventory Report') }}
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
                                <x-input-label for="filterDate" :value="__('Input Date Less Than or Equal To')" />
                                <x-text-input wire:model.live="filterDate" id="filterDate" class="block mt-1 w-full" type="date" />
                            </div>
                            <div>
                                <x-input-label for="filterQuantity" :value="__('Left Quantity')" />
                                <div class="flex mt-1">
                                    <select wire:model.live="filterQuantityOperator" class="border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm mr-2">
                                        <option value=">">{{__('>')}}</option>
                                        <option value=">=">{{__('>=')}}</option>
                                        <option value="<">{{__('<')}}</option>
                                        <option value="<=">{{__('<=')}}</option>
                                        <option value="=">{{__('=')}}</option>
                                    </select>
                                    <x-text-input wire:model.live="filterQuantity" id="filterQuantity" class="block w-full" type="number" step="1" />
                                </div>
                            </div>
                            <div>
                                <x-input-label for="search" :value="__('Search Name/Code')" />
                                <x-text-input wire:model.live.debounce.300ms="search" id="search" class="block mt-1 w-full" type="text" placeholder="{{ __('Search by name or code...') }}" />
                            </div>
                            <div>
                                <x-input-label for="filterOwnerId" :value="__('Owner')" />
                                <select wire:model.live="filterOwnerId" id="filterOwnerId" class="block mt-1 w-full rounded-md border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm">
                                    <option value="">{{ __('All Owners') }}</option>
                                    @foreach($owners as $owner)
                                        <option value="{{ $owner->id }}">{{ $owner->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <x-input-label for="filterCategoryId" :value="__('Category')" />
                                <select wire:model.live="filterCategoryId" id="filterCategoryId" class="block mt-1 w-full rounded-md border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm">
                                    <option value="">{{ __('All Categories') }}</option>
                                    @foreach($categories as $category)
                                        <option value="{{ $category->id }}">{{ $category->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="flex flex-col sm:flex-row items-end space-y-2 sm:space-y-0 sm:space-x-2">
                                <x-secondary-button wire:click="resetFilters">
                                    {{ __('Reset Filters') }}
                                </x-secondary-button>
                                <button wire:click="export" class="rounded-md bg-green-600 px-3 py-2 text-sm font-semibold text-white shadow-sm hover:bg-green-500 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-green-600">{{ __('Export to Excel') }}</button>
                            </div>
                        </div>
                    </div>

                    <div class="bg-gray-50 p-4 rounded-lg shadow-sm mb-4">
                        <h3 class="font-semibold text-lg mb-2">{{ __('Filtered Inventory Summary') }}</h3>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <p class="text-sm text-gray-600">{{ __('Total Left Quantity (Filtered):') }}</p>
                                <p class="text-xl font-bold text-gray-900">@foreach ($totalQuantity as $unitName => $unitQty)<span class="block">{{ number_format($unitQty) }} {{ $unitName }}</span>@endforeach</p>
                            </div>
                            <div>
                                <p class="text-sm text-gray-600">{{ __('Total Value at Cost (Filtered):') }}</p>
                                <p class="text-xl font-bold text-gray-900">{{ number_format($totalAmount, 2) }}</p>
                            </div>
                        </div>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="table-auto w-full">
                            <thead>
                                <tr>
                                    <th class="px-4 py-2">{{ __('ID') }}</th>
                                    <th class="px-4 py-2">{{ __('Name') }}</th>
                                    <th class="px-4 py-2">{{ __('Code') }}</th>
                                    <th class="px-4 py-2">{{ __('Category') }}</th>
                                    <th class="px-4 py-2">{{ __('Owner') }}</th>
                                    <th class="px-4 py-2">{{ __('Input Date') }}</th>
                                    <th class="px-4 py-2">{{ __('Original Quantity') }}</th>
                                    <th class="px-4 py-2">{{ __('Sold Quantity') }}</th>
                                    <th class="px-4 py-2">{{ __('Left Stock') }}</th>
                                    <th class="px-4 py-2">{{ __('Cost Price') }}</th>
                                    <th class="px-4 py-2">{{ __('Stock Value') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($items as $item)
                                    <tr>
                                        <td class="border px-4 py-2">{{ $item->id }}</td>
                                        <td class="border px-4 py-2">{{ $item->name }} / {{ $item->unit_name }}</td>
                                        <td class="border px-4 py-2">{{ $item->code }}</td>
                                        <td class="border px-4 py-2">{{ $item->category?->name }}</td>
                                        <td class="border px-4 py-2">{{ $item->owner?->name }}</td>
                                        <td class="border px-4 py-2">{{ $item->input_date?->format('Y-m-d') }}</td>
                                        <td class="border px-4 py-2 text-center">{{ $item->quantity }}</td>
                                        <td class="border px-4 py-2 text-center">{{ $item->invoiceItems()->where('unit_id', $item->unit_id)->whereHas('invoice', fn ($q) => $q->where('invoice_type', 'sell'))->sum('quantity') }}</td>
                                        <td class="border px-4 py-2 text-center">{{ $item->left_stock }}</td>
                                        <td class="border px-4 py-2 text-center">{{ number_format($item->each_price, 2) }}</td>
                                        <td class="border px-4 py-2 text-center">{{ number_format($item->left_stock * $item->each_price, 2) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="mt-4">
                        {{ $items->links() }}
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
