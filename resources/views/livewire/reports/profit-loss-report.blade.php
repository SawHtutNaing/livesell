<div>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Profit  Report') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">
                    <div class="mb-4">
                        <h3 class="font-semibold text-lg mb-2">{{ __('Date Range Filters') }}</h3>
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <div>
                                <x-input-label for="startDate" :value="__('Start Date')" />
                                <x-text-input wire:model.live="startDate" id="startDate" class="block mt-1 w-full" type="date" />
                            </div>
                            <div>
                                <x-input-label for="endDate" :value="__('End Date')" />
                                <x-text-input wire:model.live="endDate" id="endDate" class="block mt-1 w-full" type="date" />
                            </div>
                            <div class="flex flex-col sm:flex-row items-end space-y-2 sm:space-y-0 sm:space-x-2">
                                <x-primary-button wire:click="generateReport">
                                    {{ __('Generate Report') }}
                                </x-primary-button>
                                <x-secondary-button wire:click="resetFilters">
                                    {{ __('Reset Filters') }}
                                </x-secondary-button>
                            </div>
                        </div>
                    </div>

                    <div class="mt-8">
                        <h3 class="font-semibold text-lg mb-2">{{ __('Summary') }}</h3>
                        <div class="bg-gray-100 p-4 rounded-lg">
                            <p class="text-lg"><strong>{{ __('Total Revenue:') }}</strong> {{ number_format($totalRevenue, 2) }}</p>
                            <p class="text-lg"><strong>{{ __('Total Cost of Goods Sold (COGS):') }}</strong> {{ number_format($totalCogs, 2) }}</p>
                            <p class="text-lg"><strong>{{ __('Total Expenses:') }}</strong> {{ number_format($totalExpenses, 2) }}</p>
                            <hr class="my-2">
                            <p class="text-xl"><strong>{{ __('Net Profit/Loss:') }}</strong> <span class="{{ $profitLoss >= 0 ? 'text-green-600' : 'text-red-600' }}">{{ number_format($profitLoss, 2) }}</span></p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
