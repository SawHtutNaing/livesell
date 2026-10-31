<div>
    <div class="p-4 sm:p-6 lg:p-8">
        <div class="sm:flex sm:items-center">
            <div class="sm:flex-auto">
                <h1 class="text-base font-semibold leading-6 text-gray-900">Refund — {{ $invoice->invoice_number }}</h1>
                <p class="mt-2 text-sm text-gray-700">
                    {{ $invoice->buyer_name }} · {{ $invoice->buyer_phone }} ·
                    {{ $invoice->received_date?->format('M d, Y') }} ·
                    Total {{ number_format($invoice->net_total) }}
                </p>
            </div>
            <div class="mt-4 sm:ml-16 sm:mt-0 sm:flex-none">
                <a href="{{ route('invoices.list') }}" wire:navigate class="inline-flex w-full sm:w-auto justify-center items-center rounded-md bg-gray-600 px-3 py-2 text-sm font-semibold text-white shadow-sm hover:bg-gray-500">
                    {{ __('Back to Invoice List') }}
                </a>
            </div>
        </div>

        @if ($previousRefunds->isNotEmpty())
            <div class="mt-6 rounded-md bg-yellow-50 p-4 text-sm text-yellow-800 ring-1 ring-inset ring-yellow-600/20">
                Already refunded: {{ number_format($this->alreadyRefundedAmount()) }}
                ({{ $previousRefunds->pluck('invoice_number')->implode(', ') }}).
                Up to {{ number_format($this->maxRefundAmount()) }} can still be refunded.
            </div>
        @endif

        <form wire:submit="save">
            <div class="mt-6 bg-white p-4 sm:p-6 rounded-lg shadow-md">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h2 class="text-lg font-medium leading-6 text-gray-900">{{ __('Items returned') }}</h2>
                    <button type="button" wire:click="refundAll" class="rounded-md bg-white px-3 py-2 text-sm font-semibold text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 hover:bg-gray-50">
                        {{ __('Refund everything') }}
                    </button>
                </div>

                <div class="mt-4 overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-3 py-2 text-left font-semibold text-gray-900">{{ __('Item') }}</th>
                                <th class="px-3 py-2 text-right font-semibold text-gray-900">{{ __('Price') }}</th>
                                <th class="px-3 py-2 text-right font-semibold text-gray-900">{{ __('Sold') }}</th>
                                <th class="px-3 py-2 text-right font-semibold text-gray-900">{{ __('Already refunded') }}</th>
                                <th class="px-3 py-2 text-right font-semibold text-gray-900">{{ __('Return now') }}</th>
                                <th class="px-3 py-2 text-right font-semibold text-gray-900">{{ __('Value') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @foreach ($lines as $i => $line)
                                @php $left = $line['sold'] - $line['refunded']; @endphp
                                <tr wire:key="line-{{ $line['invoice_item_id'] }}">
                                    <td class="px-3 py-2 text-gray-900">{{ $line['name'] }} <span class="text-gray-500">{{ $line['unit'] }}</span></td>
                                    <td class="px-3 py-2 text-right tabular-nums">{{ number_format($line['price']) }}</td>
                                    <td class="px-3 py-2 text-right tabular-nums">{{ $line['sold'] }}</td>
                                    <td class="px-3 py-2 text-right tabular-nums text-gray-500">{{ $line['refunded'] }}</td>
                                    <td class="px-3 py-2 text-right">
                                        @if ($left > 0)
                                            <input type="number" min="0" max="{{ $left }}" wire:model.live.debounce.300ms="lines.{{ $i }}.quantity"
                                                   id="qty-{{ $line['invoice_item_id'] }}" aria-label="Quantity returned"
                                                   class="w-20 rounded-md border-0 py-1 text-right text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 focus:ring-2 focus:ring-indigo-600 sm:text-sm">
                                            <span class="text-xs text-gray-500">/ {{ $left }}</span>
                                        @else
                                            <span class="text-xs text-gray-500">{{ __('Fully refunded') }}</span>
                                        @endif
                                    </td>
                                    <td class="px-3 py-2 text-right tabular-nums">{{ number_format((int) $line['quantity'] * $line['price']) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @error('lines') <span class="text-red-600 text-sm mt-2 block">{{ $message }}</span> @enderror

                <label for="restock" class="mt-4 flex items-start gap-2">
                    <input id="restock" type="checkbox" wire:model="restock" class="mt-1 rounded border-gray-300">
                    <span class="text-sm text-gray-700">{{ __('Put the returned items back into stock') }}
                        <span class="block text-xs text-gray-500">{{ __('Untick for damaged items that can\'t be sold again.') }}</span>
                    </span>
                </label>
            </div>

            <div class="mt-6 bg-white p-4 sm:p-6 rounded-lg shadow-md">
                <h2 class="text-lg font-medium leading-6 text-gray-900">{{ __('Money returned') }}</h2>
                <div class="mt-4 grid grid-cols-1 gap-x-4 gap-y-5 sm:grid-cols-6">
                    <div class="sm:col-span-2">
                        <label for="refund_amount" class="block text-sm font-medium text-gray-900">{{ __('Refund amount') }}</label>
                        <input id="refund_amount" type="number" step="any" min="0" wire:model.live.debounce.400ms="refund_amount"
                               class="mt-2 block w-full rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 focus:ring-2 focus:ring-indigo-600 sm:text-sm">
                        <p class="mt-1 text-xs text-gray-500">Items value {{ number_format($this->itemsValue()) }} · max {{ number_format($this->maxRefundAmount()) }}</p>
                        @error('refund_amount') <span class="text-red-600 text-sm mt-1 block">{{ $message }}</span> @enderror
                    </div>
                    <div class="sm:col-span-2">
                        <label for="refund_date" class="block text-sm font-medium text-gray-900">{{ __('Refund date') }}</label>
                        <input id="refund_date" type="date" wire:model="refund_date"
                               class="mt-2 block w-full rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 focus:ring-2 focus:ring-indigo-600 sm:text-sm">
                        @error('refund_date') <span class="text-red-600 text-sm mt-1 block">{{ $message }}</span> @enderror
                    </div>
                    <div class="sm:col-span-2">
                        <label for="refund_payment_type" class="block text-sm font-medium text-gray-900">{{ __('Refunded by') }}</label>
                        <select id="refund_payment_type" wire:model="payment_type_id"
                                class="mt-2 block w-full rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 focus:ring-2 focus:ring-indigo-600 sm:text-sm">
                            <option value="">{{ __('Select a payment type') }}</option>
                            @foreach ($paymentTypes as $paymentType)
                                <option value="{{ $paymentType->id }}">{{ $paymentType->name }}</option>
                            @endforeach
                        </select>
                        @error('payment_type_id') <span class="text-red-600 text-sm mt-1 block">{{ $message }}</span> @enderror
                    </div>
                    <div class="sm:col-span-6">
                        <label for="refund_reason" class="block text-sm font-medium text-gray-900">{{ __('Reason') }}</label>
                        <input id="refund_reason" type="text" wire:model="reason" placeholder="{{ __('e.g. Wrong size, damaged item') }}"
                               class="mt-2 block w-full rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 focus:ring-2 focus:ring-indigo-600 sm:text-sm">
                        @error('reason') <span class="text-red-600 text-sm mt-1 block">{{ $message }}</span> @enderror
                    </div>
                </div>

                <div class="mt-6 flex justify-end">
                    <button type="submit" wire:loading.attr="disabled"
                            class="rounded-md bg-red-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-red-500 disabled:opacity-50">
                        {{ __('Save Refund') }}
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>
