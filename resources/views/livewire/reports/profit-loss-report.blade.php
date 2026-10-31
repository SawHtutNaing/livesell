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
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200 border border-gray-300">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">{{ __('Metric') }}</th>
                                        <th scope="col" class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">{{ __('Value') }}</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                    <tr>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">{{ __('Sales') }}<span class="block text-xs font-normal text-gray-500">{{ __('After discounts of :amount', ['amount' => number_format($totalDiscounts, 2)]) }}</span></td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-right text-gray-700">{{ number_format($totalRevenue, 2) }}</td>
                                    </tr>
                                    <tr>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">{{ __('Refunds') }}</td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-right text-red-600">− {{ number_format($totalRefunds, 2) }}</td>
                                    </tr>
                                    <tr class="bg-gray-50">
                                        <td class="px-6 py-4 whitespace-nowrap text-sm font-bold text-gray-900">{{ __('Net sales') }}</td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-bold text-gray-900">{{ number_format($totalRevenue - $totalRefunds, 2) }}</td>
                                    </tr>
                                    <tr>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">{{ __('Cost of goods sold') }}<span class="block text-xs font-normal text-gray-500">{{ __('Cost price of the pieces sold, as it was on the day of each sale') }}</span></td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-right text-red-600">− {{ number_format($totalCogs, 2) }}</td>
                                    </tr>
                                    <tr class="bg-gray-50">
                                        <td class="px-6 py-4 whitespace-nowrap text-sm font-bold text-gray-900">{{ __('Gross profit') }}</td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-bold {{ $grossProfit >= 0 ? 'text-green-700' : 'text-red-600' }}">{{ number_format($grossProfit, 2) }}</td>
                                    </tr>
                                    <tr>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">{{ __('Expenses') }}</td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-right text-red-600">− {{ number_format($totalExpenses, 2) }}</td>
                                    </tr>
                                    <tr class="bg-gray-100">
                                        <td class="px-6 py-4 whitespace-nowrap text-base font-bold text-gray-900">{{ __('Net Profit') }}</td>
                                        <td class="px-6 py-4 whitespace-nowrap text-base font-bold text-right {{ $profitLoss >= 0 ? 'text-green-600' : 'text-red-600' }}">{{ number_format($profitLoss, 2) }}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
