<div>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Refund Report') }}
        </h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                    <div>
                        <x-input-label for="refundStart" :value="__('Start Date')" />
                        <x-text-input wire:model.live="startDate" id="refundStart" class="block mt-1 w-full" type="date" />
                    </div>
                    <div>
                        <x-input-label for="refundEnd" :value="__('End Date')" />
                        <x-text-input wire:model.live="endDate" id="refundEnd" class="block mt-1 w-full" type="date" />
                    </div>
                    <div>
                        <x-input-label for="refundPayment" :value="__('Refunded by')" />
                        <select wire:model.live="paymentTypeId" id="refundPayment" class="block mt-1 w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            <option value="">{{ __('All') }}</option>
                            @foreach ($paymentTypes as $paymentType)
                                <option value="{{ $paymentType->id }}">{{ $paymentType->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <x-input-label for="refundSearch" :value="__('Search')" />
                        <x-text-input wire:model.live.debounce.300ms="search" id="refundSearch" class="block mt-1 w-full" type="text" placeholder="{{ __('Refund #, invoice #, customer, phone') }}" />
                    </div>
                </div>
                <div class="mt-4">
                    <x-secondary-button wire:click="resetFilters">{{ __('Reset Filters') }}</x-secondary-button>
                </div>
            </div>

            <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="bg-white shadow-sm sm:rounded-lg p-5">
                    <p class="text-sm text-gray-500">{{ __('Refunds') }}</p>
                    <p class="mt-1 text-2xl font-semibold tabular-nums text-gray-900">{{ number_format($refundCount) }}</p>
                </div>
                <div class="bg-white shadow-sm sm:rounded-lg p-5">
                    <p class="text-sm text-gray-500">{{ __('Money refunded') }}</p>
                    <p class="mt-1 text-2xl font-semibold tabular-nums text-red-600">{{ number_format($totalRefunded) }}</p>
                </div>
                <div class="bg-white shadow-sm sm:rounded-lg p-5">
                    <p class="text-sm text-gray-500">{{ __('Pieces returned') }}</p>
                    <p class="mt-1 text-2xl font-semibold tabular-nums text-gray-900">@foreach ($piecesReturned as $unitName => $qty)<span class="block">{{ number_format($qty) }} {{ $unitName }}</span>@endforeach</p>
                </div>
                <div class="bg-white shadow-sm sm:rounded-lg p-5">
                    <p class="text-sm text-gray-500">{{ __('Refunds vs sales') }}</p>
                    <p class="mt-1 text-2xl font-semibold tabular-nums text-gray-900">{{ number_format($refundRate, 1) }}%</p>
                </div>
            </div>

            @if ($topItems->isNotEmpty())
                <div class="bg-white shadow-sm sm:rounded-lg p-6">
                    <h3 class="font-semibold text-gray-900">{{ __('Most returned items') }}</h3>
                    <div class="mt-3 overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200 text-sm">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-3 py-2 text-left font-semibold text-gray-900">{{ __('Item') }}</th>
                                    <th class="px-3 py-2 text-right font-semibold text-gray-900">{{ __('Pieces') }}</th>
                                    <th class="px-3 py-2 text-right font-semibold text-gray-900">{{ __('Value') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                @foreach ($topItems as $row)
                                    <tr>
                                        <td class="px-3 py-2 text-gray-900">{{ $row->item->name ?? '—' }} / {{ $row->unit?->name }} <span class="text-gray-500">{{ $row->item->code ?? '' }}</span></td>
                                        <td class="px-3 py-2 text-right tabular-nums">{{ number_format($row->pieces) }}</td>
                                        <td class="px-3 py-2 text-right tabular-nums">{{ number_format($row->value) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif

            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                <h3 class="font-semibold text-gray-900">{{ __('Refunds') }}</h3>
                <div class="mt-3 overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-3 py-2 text-left font-semibold text-gray-900">{{ __('Date') }}</th>
                                <th class="px-3 py-2 text-left font-semibold text-gray-900">{{ __('Refund #') }}</th>
                                <th class="px-3 py-2 text-left font-semibold text-gray-900">{{ __('Invoice #') }}</th>
                                <th class="px-3 py-2 text-left font-semibold text-gray-900">{{ __('Customer') }}</th>
                                <th class="px-3 py-2 text-left font-semibold text-gray-900">{{ __('Items returned') }}</th>
                                <th class="px-3 py-2 text-left font-semibold text-gray-900">{{ __('Stock') }}</th>
                                <th class="px-3 py-2 text-left font-semibold text-gray-900">{{ __('Refunded by') }}</th>
                                <th class="px-3 py-2 text-left font-semibold text-gray-900">{{ __('Reason') }}</th>
                                <th class="px-3 py-2 text-right font-semibold text-gray-900">{{ __('Amount') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse ($refunds as $refund)
                                <tr wire:key="refund-{{ $refund->id }}" class="align-top">
                                    <td class="px-3 py-2 whitespace-nowrap text-gray-600">{{ $refund->received_date?->format('M d, Y') }}</td>
                                    <td class="px-3 py-2 whitespace-nowrap font-medium text-gray-900">{{ $refund->invoice_number }}</td>
                                    <td class="px-3 py-2 whitespace-nowrap text-gray-600">{{ $refund->originalInvoice->invoice_number ?? '—' }}</td>
                                    <td class="px-3 py-2 text-gray-900">{{ $refund->buyer_name }}<span class="block text-xs text-gray-500">{{ $refund->buyer_phone }}</span></td>
                                    <td class="px-3 py-2 text-gray-600">
                                        @forelse ($refund->items as $line)
                                            <span class="block">{{ $line->item->name ?? '—' }} × {{ $line->quantity }} {{ $line->unit->name ?? '' }}</span>
                                        @empty
                                            <span class="text-gray-400">{{ __('Money only') }}</span>
                                        @endforelse
                                    </td>
                                    <td class="px-3 py-2 whitespace-nowrap">
                                        @if ($refund->restocked)
                                            <span class="rounded-full bg-green-50 px-2 py-0.5 text-xs text-green-700 ring-1 ring-inset ring-green-600/20">{{ __('Back in stock') }}</span>
                                        @elseif ($refund->items->isNotEmpty())
                                            <span class="rounded-full bg-gray-100 px-2 py-0.5 text-xs text-gray-700">{{ __('Not restocked') }}</span>
                                        @endif
                                    </td>
                                    <td class="px-3 py-2 whitespace-nowrap text-gray-600">{{ $refund->paymentType->name ?? '—' }}</td>
                                    <td class="px-3 py-2 text-gray-600">{{ $refund->remark ?: '—' }}</td>
                                    <td class="px-3 py-2 whitespace-nowrap text-right font-medium tabular-nums text-red-600">{{ number_format($refund->net_total) }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="9" class="px-3 py-8 text-center text-gray-500">{{ __('No refunds in this period. Refunds are made from the Invoices list with the “Refund” button.') }}</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="mt-4">{{ $refunds->links() }}</div>
            </div>
        </div>
    </div>
</div>
