<div>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Edit Invoice') }} #{{ $invoice->invoice_number }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            @if (session()->has('success'))
                <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded relative mb-4" role="alert">
                    <span class="block sm:inline">{{ session('success') }}</span>
                </div>
            @endif

            @if ($invoice_type === 'sell')
                {{-- SELL INVOICE EDIT FORM --}}
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-4 sm:p-6 text-gray-900">
                        <form wire:submit.prevent="save" class="space-y-6">
                            <!-- Invoice Details -->
                            <div class="border-b border-gray-900/10 pb-6">
                                <h3 class="text-base font-semibold leading-7 text-gray-900">{{ __('Customer Information') }}</h3>
                                <div class="mt-6 grid grid-cols-1 gap-x-4 gap-y-6 sm:grid-cols-6">
                                    <div class="col-span-1 sm:col-span-3">
                                        <label for="buyer_name" class="block text-sm font-medium leading-6 text-gray-900">{{ __('Customer Name') }}</label>
                                        <input wire:model.blur="buyer_name" id="buyer_name" type="text" class="mt-2 block w-full rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 focus:ring-2 focus:ring-inset focus:ring-indigo-600 sm:text-sm" required />
                                        @error('buyer_name') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                                    </div>

                                    <div class="col-span-1 sm:col-span-2">
                                        <label for="buyer_phone" class="block text-sm font-medium leading-6 text-gray-900">{{ __('Customer Phone') }}</label>
                                        <div class="relative">
                                            <input type="text" wire:model.live.debounce.500ms="buyer_phone" id="buyer_phone" class="mt-2 block w-full rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 focus:ring-2 focus:ring-inset focus:ring-indigo-600 sm:text-sm">
                                            @if(!empty($buyerSearchResults))
                                                <div class="absolute z-50 mt-1 w-full bg-white shadow-lg rounded-md border border-gray-200 max-h-60 overflow-y-auto">
                                                    <ul class="py-1">
                                                        @foreach($buyerSearchResults as $buyer)
                                                            <li wire:click="selectBuyer({{ $buyer['id'] }})" class="px-4 py-2 text-sm text-gray-700 hover:bg-indigo-600 hover:text-white cursor-pointer">
                                                                {{ $buyer['name'] }} - {{ $buyer['phone'] }}
                                                            </li>
                                                        @endforeach
                                                    </ul>
                                                </div>
                                            @endif
                                        </div>
                                        @error('buyer_phone') <span class="text-red-600 text-xs mt-1 block">{{ $message }}</span> @enderror
                                    </div>

                                    <div class="col-span-1 sm:col-span-4">
                                        <label for="buyer_address" class="block text-sm font-medium leading-6 text-gray-900">{{ __('Customer Address') }}</label>
                                        <input wire:model.blur="buyer_address" id="buyer_address" type="text" class="mt-2 block w-full rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 focus:ring-2 focus:ring-inset focus:ring-indigo-600 sm:text-sm" />
                                        @error('buyer_address') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                                    </div>

                                    <div class="col-span-1 sm:col-span-2">
                                        <label for="received_date" class="block text-sm font-medium leading-6 text-gray-900">{{ __('Received Date') }}</label>
                                        <input wire:model.blur="received_date" id="received_date" type="date" class="mt-2 block w-full rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 focus:ring-2 focus:ring-inset focus:ring-indigo-600 sm:text-sm" required />
                                        @error('received_date') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                                    </div>

                                    <div class="col-span-1 sm:col-span-3">
                                        <label for="delivery_id" class="block text-sm font-medium leading-6 text-gray-900">{{ __('Delivery Service') }}</label>
                                        <select wire:model.live="delivery_id" id="delivery_id" class="mt-2 block w-full rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 focus:ring-2 focus:ring-inset focus:ring-indigo-600 sm:text-sm">
                                            <option value="">{{ __('Select Delivery (Optional)') }}</option>
                                            @foreach($deliveries as $delivery)
                                                <option value="{{ $delivery->id }}">{{ $delivery->name }}</option>
                                            @endforeach
                                        </select>
                                        @error('delivery_id') <span class="text-red-600 text-xs mt-1 block">{{ $message }}</span> @enderror
                                    </div>

                                    <div class="col-span-1 sm:col-span-3">
                                        <label for="delivery_cost" class="block text-sm font-medium leading-6 text-gray-900">{{ __('Delivery Cost') }}</label>
                                        <input type="number" step="0.01" wire:model.blur="delivery_cost" id="delivery_cost" class="mt-2 block w-full rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 focus:ring-2 focus:ring-inset focus:ring-indigo-600 sm:text-sm">
                                        @error('delivery_cost') <span class="text-red-600 text-xs mt-1 block">{{ $message }}</span> @enderror
                                    </div>

                                    <div class="col-span-1 sm:col-span-2">
                                        <label for="shop_id" class="block text-sm font-medium leading-6 text-gray-900">{{ __('Shop') }}</label>
                                        <select wire:model.live="shop_id" id="shop_id" class="mt-2 block w-full rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 focus:ring-2 focus:ring-inset focus:ring-indigo-600 sm:text-sm">
                                            <option value="">{{ __('Select a shop') }}</option>
                                            @foreach($shops as $shop)
                                                <option value="{{ $shop->id }}">{{ $shop->name }}</option>
                                            @endforeach
                                        </select>
                                        @error('shop_id') <span class="text-red-600 text-xs mt-1 block">{{ $message }}</span> @enderror
                                    </div>

                                    <div class="col-span-1 sm:col-span-2">
                                        <label for="order_status" class="block text-sm font-medium leading-6 text-gray-900">{{ __('Order Status') }}</label>
                                        <select wire:model.live="order_status" id="order_status" class="mt-2 block w-full rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 focus:ring-2 focus:ring-inset focus:ring-indigo-600 sm:text-sm">
                                            <option value="pending">{{ __('Pending') }}</option>
                                            <option value="completed">{{ __('Completed') }}</option>
                                        </select>
                                        @error('order_status') <span class="text-red-600 text-xs mt-1 block">{{ $message }}</span> @enderror
                                    </div>

                                    <div class="col-span-1 sm:col-span-2">
                                        <label for="payment_type_id" class="block text-sm font-medium leading-6 text-gray-900">{{ __('Payment Type') }}</label>
                                        <select wire:model="payment_type_id" id="payment_type_id" class="mt-2 block w-full rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 focus:ring-2 focus:ring-inset focus:ring-indigo-600 sm:text-sm">
                                            <option value="">{{ __('Select a payment type') }}</option>
                                            @foreach($paymentTypes as $paymentType)
                                                <option value="{{ $paymentType->id }}">{{ $paymentType->name }}</option>
                                            @endforeach
                                        </select>
                                        @error('payment_type_id') <span class="text-red-600 text-xs mt-1 block">{{ $message }}</span> @enderror
                                    </div>

                                    <div class="col-span-1 sm:col-span-2">
                                        <label for="transition_id" class="block text-sm font-medium leading-6 text-gray-900">{{ __('Transition ID') }}</label>
                                        <input type="text" wire:model.blur="transition_id" id="transition_id" class="mt-2 block w-full rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 focus:ring-2 focus:ring-inset focus:ring-indigo-600 sm:text-sm">
                                        @error('transition_id') <span class="text-red-600 text-xs mt-1 block">{{ $message }}</span> @enderror
                                    </div>

                                    <div class="col-span-1 sm:col-span-2">
                                        <label for="township_id" class="block text-sm font-medium leading-6 text-gray-900">{{ __('Township') }}</label>
                                        <select wire:model.live="township_id" id="township_id" class="mt-2 block w-full rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 focus:ring-2 focus:ring-inset focus:ring-indigo-600 sm:text-sm">
                                            <option value="">{{ __('Select a township') }}</option>
                                            @foreach($townships as $township)
                                                <option value="{{ $township->id }}">{{ $township->name }}</option>
                                            @endforeach
                                        </select>
                                        @error('township_id') <span class="text-red-600 text-xs mt-1 block">{{ $message }}</span> @enderror
                                    </div>

                                    <div class="col-span-1 sm:col-span-6">
                                        <label for="remark" class="block text-sm font-medium leading-6 text-gray-900">{{ __('Remark') }}</label>
                                        <textarea wire:model.blur="remark" id="remark" rows="3" class="mt-2 block w-full rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 focus:ring-2 focus:ring-inset focus:ring-indigo-600 sm:text-sm"></textarea>
                                        @error('remark') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                                    </div>
                                </div>
                            </div>

                            <!-- Items Section -->
                            <div class="border-b border-gray-900/10 pb-6">
                                <h3 class="text-base font-semibold leading-7 text-gray-900 mb-4">{{ __('Invoice Items') }}</h3>

                                <!-- Mobile Card View -->
                                @error('invoiceItems') <div class="mt-4 rounded-md bg-red-50 px-3 py-2 text-sm text-red-700 ring-1 ring-red-200">{{ $message }}</div> @enderror
                                <div class="mt-4 lg:hidden space-y-4">
                                    @forelse ($invoiceItems as $index => $item)
                                        <div wire:key="mobile-item-{{ $index }}" class="border border-gray-200 rounded-lg p-4 space-y-3 bg-gray-50">
                                            <div>
                                                <div class="mb-1 flex items-start justify-between gap-2">
                                                    <label class="block text-sm font-medium text-gray-700">{{ __('Search Item') }}</label>
                                                    @if (! $item['item_id'] && count($invoiceItems) > 1)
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
                                                <div class="flex justify-between items-start pt-2 border-t">
                                                    <div>
                                                        <div class="font-semibold text-gray-900">{{ $item['search'] }}</div>
                                                        <div class="text-xs text-gray-500 mt-1">{{ __('Available stock: :n pcs', ['n' => $item['stock']]) }}</div>
                                                        @include('partials.variant-chips')
                                                    </div>
                                                    <button type="button" wire:click="removeItem({{ $index }})" class="text-red-600 hover:text-red-800 p-1">
                                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                                                        </svg>
                                                    </button>
                                                </div>

                                                <div>
                                                    <label for="mobile-unit-{{ $index }}" class="block text-xs font-medium text-gray-700 mb-1">{{ __('Price') }}</label>
                                                    <select id="mobile-unit-{{ $index }}" wire:change="selectItemUnit({{ $index }}, $event.target.value)" class="block w-full rounded-md border-0 py-2 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 focus:ring-2 focus:ring-inset focus:ring-indigo-600 sm:text-sm">
                                                        <option value="">{{ __('Select price') }}</option>
                                                        @foreach($item['availableUnits'] as $unitOption)
                                                            <option value="{{ $unitOption['unit_id'] }}" @selected($item['unit_id'] == $unitOption['unit_id'])>
                                                                {{ $unitOption['unit_name'] }} — {{ number_format($unitOption['price'], 2) }}
                                                            </option>
                                                        @endforeach
                                                    </select>
                                                    @error('invoiceItems.'.$index.'.unit_id') <span class="text-red-600 text-xs mt-1 block">{{ $message }}</span> @enderror
                                                </div>

                                                <div class="grid grid-cols-2 gap-3 pt-2 border-t">
                                                    <div>
                                                        <label for="mobile-qty-{{ $index }}" class="block text-xs font-medium text-gray-700 mb-1">{{ __('Quantity') }}</label>
                                                        <input type="number" inputmode="numeric" id="mobile-qty-{{ $index }}" wire:model.blur="invoiceItems.{{ $index }}.quantity" class="block w-full rounded-md border-0 py-2 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 focus:ring-2 focus:ring-inset focus:ring-indigo-600 sm:text-sm" @if(!$item['unit_id']) disabled @endif>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-gray-700 mb-1">{{ __('Total') }}</label>
                                                        <div class="text-sm font-bold text-gray-900 py-2">{{ number_format($item['total'], 2) }}</div>
                                                    </div>
                                                </div>
                                            @endif
                                        </div>
                                    @empty
                                        <div class="text-center p-8 text-gray-500 border border-gray-200 rounded-lg">
                                            {{ __('No items added yet.') }}
                                        </div>
                                    @endforelse
                                </div>

                                <!-- Desktop Table View -->
                                <div class="mt-4 hidden lg:block">
                                    <div class="ring-1 ring-black ring-opacity-5 rounded-lg">
                                        <table class="min-w-full divide-y divide-gray-300">
                                            <thead class="bg-gray-50">
                                                <tr>
                                                    <th scope="col" class="py-3.5 pl-4 pr-3 text-left text-sm font-semibold text-gray-900 sm:pl-6">{{ __('Item') }}</th>
                                                    <th scope="col" class="px-3 py-3.5 text-left text-sm font-semibold text-gray-900">{{ __('Stock') }}</th>
                                                    <th scope="col" class="px-3 py-3.5 text-left text-sm font-semibold text-gray-900">{{ __('Price') }}</th>
                                                    <th scope="col" class="px-3 py-3.5 text-left text-sm font-semibold text-gray-900">{{ __('Qty') }}</th>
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
                                                                @include('partials.variant-chips')
                                                            @endif

                                                            @error('invoiceItems.'.$index.'.item_id') <span class="text-red-600 text-sm mt-1 block">{{ $message }}</span> @enderror
                                                        </td>
                                                        <td class="whitespace-nowrap px-3 py-4 text-sm text-gray-500">
                                                            @if($item['item_id'])
                                                                <span class="font-medium">{{ __(':n pcs', ['n' => $item['stock']]) }}</span>
                                                            @else
                                                                <span class="text-gray-400">-</span>
                                                            @endif
                                                        </td>
                                                        <td class="whitespace-nowrap px-3 py-4 text-sm text-gray-500">
                                                            @if($item['item_id'])
                                                                <select wire:change="selectItemUnit({{ $index }}, $event.target.value)" class="block w-44 rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 focus:ring-2 focus:ring-inset focus:ring-indigo-600 sm:text-sm">
                                                                    <option value="">{{ __('Select price') }}</option>
                                                                    @foreach($item['availableUnits'] as $unitOption)
                                                                        <option value="{{ $unitOption['unit_id'] }}" @selected($item['unit_id'] == $unitOption['unit_id'])>
                                                                            {{ $unitOption['unit_name'] }} — {{ number_format($unitOption['price'], 2) }}
                                                                        </option>
                                                                    @endforeach
                                                                </select>
                                                                @error('invoiceItems.'.$index.'.unit_id') <span class="text-red-600 text-xs mt-1 block">{{ $message }}</span> @enderror
                                                            @else
                                                                <span class="text-gray-400">-</span>
                                                            @endif
                                                        </td>
                                                        <td class="whitespace-nowrap px-3 py-4 text-sm text-gray-500">
                                                            <input type="number" inputmode="numeric" wire:model.blur="invoiceItems.{{ $index }}.quantity" class="w-20 rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 focus:ring-2 focus:ring-inset focus:ring-indigo-600" @if(!$item['unit_id']) disabled @endif>
                                                        </td>
                                                        <td class="whitespace-nowrap px-3 py-4 text-sm font-medium text-gray-900">{{ number_format($item['total'], 2) }}</td>
                                                        <td class="relative whitespace-nowrap py-4 pl-3 pr-4 text-right text-sm font-medium sm:pr-6">
                                                            <button type="button" wire:click="removeItem({{ $index }})" class="text-red-600 hover:text-red-900">{{ __('Remove') }}</button>
                                                        </td>
                                                    </tr>
                                                @empty
                                                    <tr>
                                                        <td colspan="6" class="px-3 py-8 text-center text-sm text-gray-500">{{ __('No items added yet.') }}</td>
                                                    </tr>
                                                @endforelse
                                            </tbody>
                                        </table>
                                    </div>
                                </div>

                                <div class="mt-4">
                                    <button type="button" wire:click="addItem" class="rounded-md bg-green-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-green-500 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-green-600">
                                        {{ __('+ Add Item') }}
                                    </button>
                                </div>
                            </div>

                            <!-- Totals Section -->
                            <div class="flex flex-col sm:flex-row justify-end gap-6">
                                <div class="w-full sm:w-auto sm:min-w-[320px] bg-gray-50 p-4 rounded-lg border border-gray-200">
                                    <div class="space-y-3">
                                        <div class="flex justify-between items-center pb-2 border-b border-gray-300">
                                            <span class="text-sm font-medium text-gray-700">{{ __('Subtotal') }}</span>
                                            <span class="text-sm font-semibold text-gray-900">{{ number_format($total_price, 2) }}</span>
                                        </div>
                                        <div class="flex justify-between items-center gap-4">
                                            <label for="discount" class="text-sm font-medium text-gray-700">{{ __('Discount') }}</label>
                                            <input type="number" inputmode="decimal" step="0.01" wire:model.blur="discount" id="discount" class="w-32 rounded-md border-0 py-1.5 text-right text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 focus:ring-2 focus:ring-inset focus:ring-indigo-600 sm:text-sm">
@error('discount') <span class="block text-xs text-red-600 mt-1">{{ $message }}</span> @enderror
                                        </div>
                                        <div class="flex justify-between items-center pt-2 border-t border-gray-300">
                                            <span class="text-base font-semibold text-gray-900">{{ __('Net Total') }}</span>
                                            <span class="text-lg font-bold text-indigo-600">{{ number_format($net_total, 2) }}</span>
                                        </div>
                                        @if ($refunded > 0)
                                            <div class="flex justify-between items-center">
                                                <span class="text-sm text-gray-600">{{ __('Refunded') }}</span>
                                                <span class="text-sm text-gray-700">- {{ number_format($refunded, 2) }}</span>
                                            </div>
                                        @endif
                                        <div class="flex justify-between items-center gap-4 pt-2 border-t border-gray-300">
                                            <label for="paid_now" class="text-sm font-medium text-gray-700">{{ __('Paid') }}</label>
                                            <div class="flex items-center gap-2">
                                                @if ($paidEdited || ! $paidFollowsTotal)
                                                    <button type="button" wire:click="payInFull" class="text-xs font-semibold text-indigo-600 hover:text-indigo-800">{{ __('Full') }}</button>
                                                @endif
                                                <input type="number" inputmode="decimal" step="0.01" min="0" wire:model.blur="paid_now" id="paid_now" class="w-32 rounded-md border-0 py-1.5 text-right text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 focus:ring-2 focus:ring-inset focus:ring-indigo-600 sm:text-sm">
                                            </div>
                                        </div>
                                        @error('paid_now') <span class="text-red-600 text-xs block">{{ $message }}</span> @enderror
                                        @php $balanceDue = max(0, round($net_total - $refunded - $paid_now, 2)); @endphp
                                        @if ($balanceDue > 0)
                                            <div class="rounded-md bg-amber-50 border border-amber-200 p-3 space-y-2">
                                                <div class="flex justify-between items-center">
                                                    <span class="text-sm font-semibold text-amber-900">{{ __('Credit (to receive)') }}</span>
                                                    <span class="text-base font-bold text-amber-700">{{ number_format($balanceDue, 2) }}</span>
                                                </div>
                                                <div class="flex justify-between items-center gap-2">
                                                    <label for="due_date" class="text-xs font-medium text-amber-900">{{ __('Due date') }}</label>
                                                    <input type="date" wire:model.blur="due_date" id="due_date" class="block w-40 rounded-md border-0 py-1 text-gray-900 shadow-sm ring-1 ring-inset ring-amber-300 sm:text-sm">
@error('due_date') <span class="block text-xs text-red-600 mt-1">{{ $message }}</span> @enderror
                                                </div>
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            </div>

                            <div class="flex flex-col-reverse sm:flex-row items-stretch sm:items-center justify-end gap-3 pt-6 border-t">
                                <a href="{{ route('invoices.list') }}" class="w-full sm:w-auto text-center px-4 py-2 text-sm font-semibold text-gray-900 bg-white border border-gray-300 rounded-md hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">
                                    {{ __('Cancel') }}
                                </a>
                                <button type="submit" class="w-full sm:w-auto rounded-md bg-indigo-600 px-6 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-600">
                                    {{ __('Update Invoice') }}
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            @else
                {{-- RETURN INVOICE EDIT FORM --}}
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-4 sm:p-6 text-gray-900">
                        @if($originalInvoice)
                            <div class="border-b border-gray-900/10 pb-6 mb-6">
                                <h2 class="text-base font-semibold leading-7 text-gray-900">Return Details for Original Invoice #{{ $originalInvoice->invoice_number }}</h2>
                                <div class="mt-4 space-y-1">
                                    <p class="text-sm"><strong class="font-medium">{{ __('Customer:') }}</strong> {{ $originalInvoice->buyer_name }}</p>
                                    <p class="text-sm"><strong class="font-medium">{{ __('Phone:') }}</strong> {{ $originalInvoice->buyer_phone }}</p>
                                </div>
                            </div>

                            <form wire:submit.prevent="save" class="space-y-6">
                                <!-- Mobile Card View -->
                                <div class="lg:hidden space-y-4">
                                    @foreach ($returnItems as $index => $item)
                                        <div wire:key="mobile-return-{{ $index }}" class="border border-gray-200 rounded-lg p-4 space-y-3 bg-gray-50">
                                            <div class="font-semibold text-gray-900">{{ $item['item_name'] }}</div>

                                            <div class="grid grid-cols-2 gap-3 pt-2 border-t">
                                                <div>
                                                    <label class="block text-xs font-medium text-gray-700 mb-1">{{ __('Sold Qty') }}</label>
                                                    <div class="text-sm font-semibold text-gray-900 py-2">{{ $item['original_quantity'] }}</div>
                                                </div>
                                                <div>
                                                    <label for="mobile-return-qty-{{ $index }}" class="block text-xs font-medium text-gray-700 mb-1">{{ __('Return Qty') }}</label>
                                                    <input type="number" inputmode="numeric" id="mobile-return-qty-{{ $index }}" wire:model.blur="returnItems.{{ $index }}.return_quantity" class="block w-full rounded-md border-0 py-2 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 focus:ring-2 focus:ring-inset focus:ring-yellow-600 sm:text-sm" max="{{ $item['original_quantity'] }}">
                                                </div>
                                            </div>

                                            <div class="grid grid-cols-2 gap-3 pt-2 border-t">
                                                <div>
                                                    <label class="block text-xs font-medium text-gray-700 mb-1">{{ __('Price') }}</label>
                                                    <div class="text-sm text-gray-900 py-2">{{ number_format($item['price'], 2) }}</div>
                                                </div>
                                                <div>
                                                    <label class="block text-xs font-medium text-gray-700 mb-1">{{ __('Total') }}</label>
                                                    <div class="text-sm font-bold text-gray-900 py-2">{{ number_format($item['total'], 2) }}</div>
                                                </div>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>

                                <!-- Desktop Table View -->
                                <div class="hidden lg:block overflow-x-auto">
                                    <div class="inline-block min-w-full align-middle">
                                        <div class="overflow-hidden shadow ring-1 ring-black ring-opacity-5 sm:rounded-lg">
                                            <table class="min-w-full divide-y divide-gray-300">
                                                <thead class="bg-gray-50">
                                                    <tr>
                                                        <th scope="col" class="py-3.5 pl-4 pr-3 text-left text-sm font-semibold text-gray-900 sm:pl-6">{{ __('Item') }}</th>
                                                        <th scope="col" class="px-3 py-3.5 text-left text-sm font-semibold text-gray-900">{{ __('Sold Qty') }}</th>
                                                        <th scope="col" class="px-3 py-3.5 text-left text-sm font-semibold text-gray-900">{{ __('Return Qty') }}</th>
                                                        <th scope="col" class="px-3 py-3.5 text-left text-sm font-semibold text-gray-900">{{ __('Price') }}</th>
                                                        <th scope="col" class="px-3 py-3.5 text-left text-sm font-semibold text-gray-900">{{ __('Total') }}</th>
                                                    </tr>
                                                </thead>
                                                <tbody class="divide-y divide-gray-200 bg-white">
                                                    @foreach ($returnItems as $index => $item)
                                                        <tr wire:key="desktop-return-{{ $index }}">
                                                            <td class="whitespace-nowrap py-4 pl-4 pr-3 text-sm font-medium text-gray-900 sm:pl-6">{{ $item['item_name'] }}</td>
                                                            <td class="whitespace-nowrap px-3 py-4 text-sm text-gray-500">{{ $item['original_quantity'] }}</td>
                                                            <td class="whitespace-nowrap px-3 py-4 text-sm text-gray-500">
                                                                <input type="number" inputmode="numeric" wire:model.blur="returnItems.{{ $index }}.return_quantity" class="w-20 rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 focus:ring-2 focus:ring-inset focus:ring-yellow-600" max="{{ $item['original_quantity'] }}">
                                                            </td>
                                                            <td class="whitespace-nowrap px-3 py-4 text-sm text-gray-500">{{ number_format($item['price'], 2) }}</td>
                                                            <td class="whitespace-nowrap px-3 py-4 text-sm font-medium text-gray-900">{{ number_format($item['total'], 2) }}</td>
                                                        </tr>
                                                    @endforeach
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>

                                <!-- Totals -->
                                <div class="flex flex-col sm:flex-row justify-end gap-6 pt-6">
                                    <div class="w-full sm:w-auto sm:min-w-[320px] bg-gray-50 p-4 rounded-lg border border-gray-200">
                                        <div class="space-y-3">
                                            <div class="flex justify-between items-center pb-2 border-b border-gray-300">
                                                <span class="text-sm font-medium text-gray-700">{{ __('Return Subtotal') }}</span>
                                                <span class="text-sm font-semibold text-gray-900">{{ number_format($total_price, 2) }}</span>
                                            </div>
                                            <div class="flex justify-between items-center gap-4">
                                                <label for="discount" class="text-sm font-medium text-gray-700">{{ __('Discount') }}</label>
                                                <input type="number" inputmode="decimal" step="0.01" wire:model.blur="discount" id="discount" class="w-32 rounded-md border-0 py-1.5 text-right text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 focus:ring-2 focus:ring-inset focus:ring-yellow-600 sm:text-sm">
@error('discount') <span class="block text-xs text-red-600 mt-1">{{ $message }}</span> @enderror
                                            </div>
                                            <div class="flex justify-between items-center gap-4">
                                                <label for="lost_amount" class="text-sm font-medium text-gray-700">{{ __('Lost/Damaged') }}</label>
                                                <input type="number" inputmode="decimal" step="0.01" wire:model.blur="lost_amount" id="lost_amount" class="w-32 rounded-md border-0 py-1.5 text-right text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 focus:ring-2 focus:ring-inset focus:ring-yellow-600 sm:text-sm">
@error('lost_amount') <span class="block text-xs text-red-600 mt-1">{{ $message }}</span> @enderror
                                            </div>
                                            <div class="flex justify-between items-center pt-2 border-t border-gray-300">
                                                <span class="text-base font-semibold text-gray-900">{{ __('Net Refund') }}</span>
                                                <span class="text-lg font-bold text-yellow-600">{{ number_format($net_total, 2) }}</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Remark -->
                                <div>
                                    <label for="remark" class="block text-sm font-medium leading-6 text-gray-900">{{ __('Remark') }}</label>
                                    <textarea wire:model.blur="remark" id="remark" rows="3" class="mt-2 block w-full rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 focus:ring-2 focus:ring-inset focus:ring-yellow-600 sm:text-sm"></textarea>
                                </div>

                                <div class="flex flex-col-reverse sm:flex-row items-stretch sm:items-center justify-end gap-3 pt-6 border-t">
                                    <a href="{{ route('invoices.list') }}" class="w-full sm:w-auto text-center px-4 py-2 text-sm font-semibold text-gray-900 bg-white border border-gray-300 rounded-md hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-yellow-500">
                                        {{ __('Cancel') }}
                                    </a>
                                    <button type="submit" class="w-full sm:w-auto rounded-md bg-yellow-600 px-6 py-2 text-sm font-semibold text-white shadow-sm hover:bg-yellow-500 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-yellow-600">
                                        {{ __('Update Return') }}
                                    </button>
                                </div>
                            </form>
                        @else
                            <div class="text-center py-12">
                                <svg class="mx-auto h-12 w-12 text-red-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                                </svg>
                                <h3 class="mt-4 text-lg font-medium text-gray-900">{{ __('Original Invoice Not Found') }}</h3>
                                <p class="mt-2 text-sm text-gray-500">{{ __('Could not find the original invoice for this return.') }}</p>
                            </div>
                        @endif
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>
