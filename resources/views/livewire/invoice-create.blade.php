<div>
    <div class="p-4 sm:p-6 lg:p-8">
        <div class="sm:flex sm:items-center">
            <div class="sm:flex-auto">
                <h1 class="text-base font-semibold leading-6 text-gray-900">{{ __('Create Sale') }}</h1>
                <p class="mt-2 text-sm text-gray-700">{{ __('Fill out the form below to create a new sale.') }}</p>
            </div>
             <div class="mt-4 sm:ml-16 sm:mt-0 sm:flex-none">
                <a href="{{ route('invoices.list') }}" class="inline-flex w-full sm:w-auto justify-center items-center rounded-md bg-gray-600 px-3 py-2 text-sm font-semibold text-white shadow-sm hover:bg-gray-500 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-gray-600">
                    {{ __('Back to Sale List') }}
                </a>
            </div>
        </div>

        <form wire:submit.prevent="save">
            <div x-data="{ walkIn: $wire.entangle('walk_in').live }" class="mt-8 rounded-lg bg-white p-4 shadow-md sm:p-6">
                <div class="flex flex-wrap items-center justify-between gap-4">
                    <h2 class="text-lg font-medium text-gray-900">{{ __('Customer Information') }}</h2>
                    <label class="inline-flex cursor-pointer items-center gap-2 rounded-lg border border-gray-200 bg-gray-50 px-4 py-2 text-sm font-semibold text-gray-900">
                        <input type="checkbox" x-model="walkIn" class="h-4 w-4 rounded border-gray-300 text-indigo-600 focus:ring-indigo-600">
                        {{ __('Walk-in customer') }}
                    </label>
                </div>
                <div class="mt-5 max-w-xs">
                    <label for="received_date" class="block text-sm font-medium text-gray-900">{{ __('Sale Date') }}</label>
                    <input wire:model.blur="received_date" id="received_date" type="date" required class="mt-2 block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                    @error('received_date') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
                </div>
                <div x-show="walkIn" x-cloak x-transition.opacity.duration.200ms class="mt-4 rounded-md bg-indigo-50 px-4 py-3 text-sm text-indigo-800">
                    {{ __('Customer details are not needed for a walk-in sale.') }}
                </div>
                <div x-show="!walkIn" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 -translate-y-2" x-transition:enter-end="opacity-100 translate-y-0" x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100 translate-y-0" x-transition:leave-end="opacity-0 -translate-y-2">
                    <fieldset :disabled="walkIn" class="mt-6 grid grid-cols-1 gap-5 sm:grid-cols-6">
                        <div class="sm:col-span-3">
                            <label for="buyer_name" class="block text-sm font-medium text-gray-900">{{ __('Customer Name') }} <span class="font-normal text-gray-500">({{ __('Optional') }})</span></label>
                            <input wire:model.blur="buyer_name" id="buyer_name" type="text" autocomplete="name" class="mt-2 block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            @error('buyer_name') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
                        </div>
                        <div class="sm:col-span-3">
                            <label for="buyer_phone" class="block text-sm font-medium text-gray-900">{{ __('Customer Phone') }} <span class="font-normal text-gray-500">({{ __('Optional') }})</span></label>
                            <div class="relative">
                                <input wire:model.live.debounce.500ms="buyer_phone" id="buyer_phone" type="tel" autocomplete="tel" class="mt-2 block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                @if ($buyerSearchResults)
                                    <div class="absolute z-50 mt-1 w-full overflow-hidden rounded-md border border-gray-200 bg-white shadow-lg">
                                        @foreach ($buyerSearchResults as $buyer)
                                            <button type="button" wire:click="selectBuyer({{ $buyer['id'] }})" class="block w-full px-4 py-2 text-left text-sm text-gray-700 hover:bg-indigo-50">
                                                {{ $buyer['name'] }} — {{ $buyer['phone'] }}
                                            </button>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                            @error('buyer_phone') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
                        </div>
                        <div class="sm:col-span-6">
                            <label for="buyer_address" class="block text-sm font-medium text-gray-900">{{ __('Customer Address') }} <span class="font-normal text-gray-500">({{ __('Optional') }})</span></label>
                            <textarea wire:model.blur="buyer_address" id="buyer_address" rows="2" class="mt-2 block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"></textarea>
                            @error('buyer_address') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
                        </div>
                    @if ($loyaltyEnabled)
                    <div class="col-span-1 sm:col-span-6 rounded-lg border border-amber-200 bg-amber-50 p-4">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <h3 class="text-sm font-semibold text-amber-900">{{ __('Loyalty points') }}</h3>
                            @if ($buyer_id)
                                <span class="text-sm text-amber-900">{{ __('Balance:') }} <span class="font-bold">{{ number_format($buyer_points) }}</span> {{ __('points') }}</span>
                            @elseif (trim($buyer_phone) !== '')
                                <span class="text-sm text-amber-800">{{ __('New customer — starts at 0 points') }}</span>
                            @else
                                <span class="text-sm text-amber-800">{{ __('Enter the customer phone to see their points') }}</span>
                            @endif
                        </div>
                        <div class="mt-3 grid grid-cols-2 gap-4 sm:max-w-md">
                            <div>
                                <label for="points_earned" class="block text-xs font-medium text-gray-700">{{ __('Points to add') }}</label>
                                <input type="number" min="0" step="1" inputmode="numeric" wire:model.blur="points_earned" id="points_earned" class="mt-1 block w-full rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 focus:ring-2 focus:ring-inset focus:ring-amber-500 sm:text-sm">
                                @error('points_earned') <span class="text-red-600 text-xs mt-1 block">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label for="points_used" class="block text-xs font-medium text-gray-700">{{ __('Points to use') }}</label>
                                <input type="number" min="0" step="1" inputmode="numeric" max="{{ (int) $buyer_points }}" wire:model.blur="points_used" id="points_used" @disabled(! $buyer_id || ! $buyer_points) class="mt-1 block w-full rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 focus:ring-2 focus:ring-inset focus:ring-amber-500 disabled:bg-gray-100 disabled:text-gray-400 sm:text-sm">
                                @error('points_used') <span class="text-red-600 text-xs mt-1 block">{{ $message }}</span> @enderror
                            </div>
                        </div>
                        @if ($buyer_id && ($points_earned || $points_used))
                            <p class="mt-2 text-xs text-amber-900">{{ __('After this sale: :n points', ['n' => number_format($buyer_points + $points_earned - $points_used)]) }}</p>
                        @endif
                    </div>

                    @endif
                    </fieldset>
                </div>
            </div>

            <div class="mt-8 bg-white p-4 sm:p-6 rounded-lg shadow-md">
                <h2 class="text-lg font-medium leading-6 text-gray-900">{{ __('Sale Items') }}</h2>

                <div class="mt-4">
                    @include('partials.barcode-scan')
                </div>

                @error('invoiceItems') <div class="mt-4 rounded-md bg-red-50 px-3 py-2 text-sm text-red-700 ring-1 ring-red-200">{{ $message }}</div> @enderror

                <!-- Mobile Card View -->
                <div class="mt-6 lg:hidden space-y-4">
                    @foreach ($invoiceItems as $index => $item)
                        <div wire:key="mobile-item-{{ $index }}" class="border border-gray-200 rounded-lg p-4 space-y-3 bg-gray-50">
                            <div>
                                <div class="mb-1 flex items-start justify-between gap-2">
                                    <label class="block text-sm font-medium text-gray-700">{{ __('Search Item') }}</label>
                                    @if (count($invoiceItems) > 1 || $item['item_id'])
                                    <button type="button" wire:click="removeItem({{ $index }})" title="{{ __('Remove Item') }}" class="-mr-1 -mt-1 rounded p-1 text-gray-400 hover:bg-red-50 hover:text-red-600">
                                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                                    </button>
                                    @endif
                                </div>
                                <div class="relative">
                                    <input type="text" wire:model.live.debounce.500ms="invoiceItems.{{ $index }}.search" class="block w-full rounded-md border-0 py-2 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 placeholder:text-gray-400 focus:ring-2 focus:ring-inset focus:ring-indigo-600 sm:text-sm" placeholder="{{ __('Search by name or code') }}">
                                    @if(!empty($item['searchResults']))
                                        <div class="absolute z-50 mt-1 left-0 right-0 bg-white shadow-lg rounded-md border border-gray-200 max-h-48 overflow-y-auto">
                                            <ul class="py-1">
                                                @foreach($item['searchResults'] as $result)
                                                    <li wire:click.prevent="selectItem({{ $index }}, {{ $result['id'] }})" class="px-4 py-2 text-sm text-gray-700 hover:bg-indigo-600 hover:text-white cursor-pointer">
                                                        {{ $result['name'] }} ({{ $result['code'] }})
                                                    </li>
                                                @endforeach
                                            </ul>
                                        </div>
                                    @endif
                                </div>
                                @error('invoiceItems.'.$index.'.item_id') <span class="text-red-600 text-xs mt-1 block">{{ $message }}</span> @enderror
                            </div>

                            @if($item['item_id'])
                                <div class="pt-2 border-t">
                                    <div class="text-sm font-semibold text-gray-900">{{ $item['search'] }}</div>
                                    <div class="text-xs text-gray-500 mt-1">{{ ($item['is_service'] ?? false) ? __('Service') : __('Available stock: :n pcs', ['n' => $item['stock']]) }}</div>
                                    @include('partials.item-history-button')

                                </div>

                                <div>
                                    <label for="mobile-price-{{ $index }}" class="block text-xs font-medium text-gray-700 mb-1">{{ __('Sell price') }}</label>
                                    <input id="mobile-price-{{ $index }}" type="number" min="0" step="0.01" inputmode="decimal" wire:model.live.debounce.300ms="invoiceItems.{{ $index }}.price" placeholder="{{ __('Enter sell price') }}" class="block w-full min-w-[120px] rounded-md border-gray-300 py-2 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                    @error('invoiceItems.'.$index.'.price') <span class="text-red-600 text-xs mt-1 block">{{ $message }}</span> @enderror
                                </div>

                                <div class="grid grid-cols-2 gap-3">
                                    <div>
                                        <label for="mobile-qty-{{ $index }}" class="block text-xs font-medium text-gray-700 mb-1">{{ __('Quantity') }}</label>
                                        <input type="number" inputmode="numeric" id="mobile-qty-{{ $index }}" wire:model.blur="invoiceItems.{{ $index }}.quantity" class="block w-full rounded-md border-0 py-2 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 focus:ring-2 focus:ring-inset focus:ring-indigo-600 sm:text-sm" min="1" @if (! ($item['is_service'] ?? false)) max="{{ $item['stock'] }}" @endif @if(!$item['unit_id']) disabled @endif>
                                        @error('invoiceItems.'.$index.'.quantity') <span class="text-red-600 text-xs mt-1 block">{{ $message }}</span> @enderror
                                    </div>
                                    <div>
                                        <label class="block text-xs font-medium text-gray-700 mb-1">{{ __('Total') }}</label>
                                        <div class="text-sm font-bold text-gray-900 py-2">{{ number_format($item['total'], 2) }}</div>
                                    </div>
                                </div>

                            @endif
                        </div>
                    @endforeach
                </div>

                <!-- Desktop Table View -->
                <div class="mt-6 hidden lg:block">
                    <div class="ring-1 ring-black ring-opacity-5 rounded-lg">
                        <table class="min-w-full divide-y divide-gray-300">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th scope="col" class="py-3.5 pl-4 pr-3 text-left text-sm font-semibold text-gray-900 sm:pl-6">{{ __('Item') }}</th>
                                    <th scope="col" class="px-3 py-3.5 text-left text-sm font-semibold text-gray-900">{{ __('Stock') }}</th>
                                    <th scope="col" class="px-3 py-3.5 text-left text-sm font-semibold text-gray-900">{{ __('Sell price') }}</th>
                                    <th scope="col" class="px-3 py-3.5 text-left text-sm font-semibold text-gray-900">{{ __('Quantity') }}</th>
                                    <th scope="col" class="px-3 py-3.5 text-left text-sm font-semibold text-gray-900">{{ __('Total') }}</th>
                                    <th scope="col" class="relative py-3.5 pl-3 pr-4 sm:pr-6">
                                        <span class="sr-only">{{ __('Actions') }}</span>
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200 bg-white">
                                @forelse ($invoiceItems as $index => $item)
                                    <tr wire:key="desktop-item-{{ $index }}">
                                        <td class="py-4 pl-4 pr-3 text-sm sm:pl-6" style="position: relative;">
                                            <input type="text" wire:model.live.debounce.500ms="invoiceItems.{{ $index }}.search" class="block w-full min-w-[200px] rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 placeholder:text-gray-400 focus:ring-2 focus:ring-inset focus:ring-indigo-600 sm:text-sm" placeholder="{{ __('Search by name or code') }}">

                                            @if(!empty($item['searchResults']))
                                                <ul class="absolute bg-white shadow-lg rounded-md border border-gray-200 max-h-60 overflow-y-auto" style="z-index: 9999; top: 100%; left: 0; right: 0; margin-top: 4px;">
                                                    @foreach($item['searchResults'] as $result)
                                                        <li wire:click.prevent="selectItem({{ $index }}, {{ $result['id'] }})" class="px-4 py-2 text-sm text-gray-700 hover:bg-indigo-600 hover:text-white cursor-pointer">
                                                            {{ $result['name'] }} ({{ $result['code'] }})
                                                        </li>
                                                    @endforeach
                                                </ul>
                                            @endif

                                            @if($item['item_id'])
                                                <div class="mt-1 text-xs text-gray-500">{{ $item['search'] }}</div>
                                                @include('partials.item-history-button')

                                            @endif

                                            @error('invoiceItems.'.$index.'.item_id') <span class="text-red-600 text-sm mt-1 block">{{ $message }}</span> @enderror
                                        </td>
                                        <td class="whitespace-nowrap px-3 py-4 text-sm text-gray-500">
                                            @if($item['item_id'])
                                                <span class="font-medium">{{ ($item['is_service'] ?? false) ? __('Service') : __(':n pcs', ['n' => $item['stock']]) }}</span>
                                            @else
                                                <span class="text-gray-400">-</span>
                                            @endif
                                        </td>
                                        <td class="whitespace-nowrap px-3 py-4 text-sm text-gray-500">
                                            @if($item['item_id'])
                                                <input type="number" min="0" step="0.01" inputmode="decimal" wire:model.live.debounce.300ms="invoiceItems.{{ $index }}.price" placeholder="{{ __('Enter sell price') }}" class="block w-full min-w-[120px] rounded-md border-gray-300 py-2 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                                @error('invoiceItems.'.$index.'.price') <span class="text-red-600 text-xs mt-1 block">{{ $message }}</span> @enderror
                                            @else
                                                <span class="text-gray-400">-</span>
                                            @endif
                                        </td>
                                        <td class="whitespace-nowrap px-3 py-4 text-sm text-gray-500">
                                            <input type="number" inputmode="numeric" wire:model.blur="invoiceItems.{{ $index }}.quantity" class="block w-24 rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 focus:ring-2 focus:ring-inset focus:ring-indigo-600 sm:text-sm" min="1" @if (! ($item['is_service'] ?? false)) max="{{ $item['stock'] }}" @endif @if(!$item['unit_id']) disabled @endif>
                                            @error('invoiceItems.'.$index.'.quantity') <span class="text-red-600 text-sm mt-1 block">{{ $message }}</span> @enderror
                                        </td>
                                        <td class="whitespace-nowrap px-3 py-4 text-sm font-medium text-gray-900">{{ number_format($item['total'], 2) }}</td>
                                        <td class="relative whitespace-nowrap py-4 pl-3 pr-4 text-right text-sm font-medium sm:pr-6">
                                            <button type="button" wire:click="removeItem({{ $index }})" class="text-red-600 hover:text-red-900 font-medium focus:outline-none focus:underline">
                                                {{ __('Remove') }}
                                            </button>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="px-3 py-8 text-center text-sm text-gray-500">
                                            {{ __('No items added yet. Click "Add Item" below to get started.') }}
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="mt-4 flex flex-col lg:flex-row lg:justify-between lg:items-start gap-6">
                    <div class="w-full lg:w-2/3 space-y-4">
                        <button type="button" wire:click="addItem" class="w-full sm:w-auto rounded-md bg-green-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-green-500 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-green-600">
                            {{ __('+ Add Item') }}
                        </button>
                        <div>
                            <label for="remark" class="block text-sm font-medium leading-6 text-gray-900">{{ __('Remark') }}</label>
                            <textarea wire:model.blur="remark" id="remark" rows="3" class="mt-2 block w-full rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 focus:ring-2 focus:ring-inset focus:ring-indigo-600 sm:text-sm"></textarea>
                        </div>
                    </div>

                    <div class="w-full lg:w-1/3 bg-gray-50 p-4 rounded-lg border border-gray-200">
                        <div class="space-y-3">
                            <div class="flex justify-between items-center pb-2 border-b border-gray-300">
                                <span class="text-sm font-medium text-gray-700">{{ __('Subtotal') }}</span>
                                <span class="text-sm font-semibold text-gray-900">{{ number_format($total_price, 2) }}</span>
                            </div>
                            <div class="flex justify-between items-center pt-2">
                                <span class="text-base font-semibold text-gray-900">{{ __('Net Total') }}</span>
                                <span class="text-lg font-bold text-indigo-600">{{ number_format($net_total, 2) }}</span>
                            </div>

                            <div class="flex items-center justify-between gap-2 border-t border-gray-300 pt-2">
                                <span class="text-sm font-medium text-gray-700">{{ __('Total paid') }}</span>
                                <span class="text-sm font-semibold text-gray-900">{{ number_format($paid_now, 2) }}</span>
                            </div>
                            @error('paid_now') <span class="text-red-600 text-xs block">{{ $message }}</span> @enderror

                            @php $balanceDue = max(0, round($net_total - $paid_now, 2)); @endphp
                            @if ($balanceDue > 0)
                                <div class="rounded-md bg-amber-50 border border-amber-200 p-3 space-y-2">
                                    <div class="flex justify-between items-center">
                                        <span class="text-sm font-semibold text-amber-900">{{ __('Credit (to receive)') }}</span>
                                        <span class="text-base font-bold text-amber-700">{{ number_format($balanceDue, 2) }}</span>
                                    </div>
                                    <div class="flex justify-between items-center gap-2">
                                        <label for="due_date" class="text-xs font-medium text-amber-900">{{ __('Due date') }}</label>
                                        <input type="date" wire:model.blur="due_date" id="due_date" class="block w-40 rounded-md border-0 py-1 text-gray-900 shadow-sm ring-1 ring-inset ring-amber-300 focus:ring-2 focus:ring-inset focus:ring-amber-500 sm:text-sm">
@error('due_date') <span class="block text-xs text-red-600 mt-1">{{ $message }}</span> @enderror
                                    </div>
                                    <p class="text-xs text-amber-800">{{ __('The remaining amount will be recorded as an outstanding balance.') }}</p>
                                </div>
                            @else
                                <div class="flex justify-between items-center">
                                    <span class="text-xs font-medium text-green-700">{{ __('Paid in full') }}</span>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            <div class="mt-6 rounded-lg bg-white p-4 shadow-md sm:p-6">
                <div class="flex items-center justify-between gap-3">
                    <h2 class="text-lg font-medium text-gray-900">{{ __('Payments') }}</h2>
                    <button type="button" wire:click="addPayment" wire:loading.attr="disabled" wire:target="addPayment" class="inline-flex items-center gap-2 rounded-md bg-indigo-50 px-3 py-2 text-sm font-semibold text-indigo-700 hover:bg-indigo-100 disabled:opacity-50">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" d="M12 5v14M5 12h14"/></svg>
                        {{ __('Add payment') }}
                    </button>
                </div>
                <div class="mt-4 space-y-3">
                    @foreach ($payments as $index => $payment)
                        <div wire:key="sale-payment-{{ $payment['key'] ?? $index }}" wire:transition class="grid grid-cols-1 items-start gap-3 rounded-lg border border-gray-200 p-3 sm:grid-cols-12">
                            <div class="sm:col-span-6">
                                <label for="payment-type-{{ $index }}" class="block text-sm font-medium text-gray-900">{{ __('Payment Type') }}</label>
                                <select id="payment-type-{{ $index }}" wire:model.live="payments.{{ $index }}.payment_type_id" class="mt-2 block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                    <option value="">{{ __('Select a payment type') }}</option>
                                    @foreach ($paymentTypes as $paymentType)
                                        <option value="{{ $paymentType->id }}">{{ $paymentType->name }}</option>
                                    @endforeach
                                </select>
                                @error('payments.'.$index.'.payment_type_id') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
                            </div>
                            <div class="sm:col-span-5">
                                <label for="payment-amount-{{ $index }}" class="block text-sm font-medium text-gray-900">{{ __('Amount') }}</label>
                                <input id="payment-amount-{{ $index }}" type="number" min="0" step="0.01" inputmode="decimal" wire:model.live.debounce.300ms="payments.{{ $index }}.amount" class="mt-2 block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                @error('payments.'.$index.'.amount') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
                            </div>
                            <div class="sm:col-span-1 sm:pt-8">
                                @if (count($payments) > 1)
                                    <button type="button" wire:click="removePayment({{ $index }})" aria-label="{{ __('Remove payment') }}" class="rounded-md p-2 text-red-600 hover:bg-red-50">
                                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" d="m6 6 12 12M18 6 6 18"/></svg>
                                    </button>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
                @error('payments') <span class="mt-2 block text-sm text-red-600">{{ $message }}</span> @enderror
                @error('paid_now') <span class="mt-2 block text-sm text-red-600">{{ $message }}</span> @enderror
                <div class="mt-4 flex items-center justify-between border-t border-gray-200 pt-4">
                    <span class="text-sm font-semibold text-gray-900">{{ __('Total paid') }}: {{ number_format($paid_now, 2) }}</span>
                    <button type="button" wire:click="payInFull" class="text-sm font-semibold text-indigo-600 hover:text-indigo-800">{{ __('Pay remaining balance') }}</button>
                </div>
            </div>

            <div class="mt-6 flex flex-col-reverse sm:flex-row items-stretch sm:items-center justify-end gap-3 sm:gap-x-6">
                <a href="{{ route('invoices.list') }}" class="w-full sm:w-auto text-center px-4 py-2 text-sm font-semibold leading-6 text-gray-900 bg-white border border-gray-300 rounded-md hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-gray-500">
                    {{ __('Cancel') }}
                </a>
                <button type="submit" class="w-full sm:w-auto rounded-md bg-indigo-600 px-6 py-3 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-600">
                    {{ __('Save Sale') }}
                </button>
            </div>
        </form>
        <livewire:item-history />
    </div>
</div>
