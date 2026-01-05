<div>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Edit Invoice') }} #{{ $invoice->invoice_number }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">
                    @if (session()->has('success'))
                        <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded relative" role="alert">
                            <span class="block sm:inline">{{ session('success') }}</span>
                        </div>
                    @endif

                    <form wire:submit.prevent="save" class="space-y-6">
                        <!-- Invoice Details -->
                        <div class="border-b border-gray-900/10 pb-6">
                            <h2 class="text-base font-semibold leading-7 text-gray-900">Invoice Information</h2>
                            <p class="mt-1 text-sm leading-6 text-gray-600">Edit the invoice details and items.</p>

                            <div class="mt-6 grid grid-cols-1 gap-x-6 gap-y-8 sm:grid-cols-6">
                                <div class="sm:col-span-3">
                                    <label for="buyer_name" class="block text-sm font-medium leading-6 text-gray-900">Buyer Name</label>
                                    <input wire:model.live="buyer_name" id="buyer_name" name="buyer_name" type="text" class="mt-1 block w-full rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300" required autocomplete="buyer_name" />
                                    <x-input-error class="mt-2" :messages="$errors->get('buyer_name')" />
                                </div>

                                <div class="sm:col-span-3">
                                    <label for="buyer_phone" class="block text-sm font-medium leading-6 text-gray-900">Buyer Phone</label>
                                    <input wire:model.live="buyer_phone" id="buyer_phone" name="buyer_phone" type="text" class="mt-1 block w-full rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300" autocomplete="buyer_phone" />
                                    <x-input-error class="mt-2" :messages="$errors->get('buyer_phone')" />
                                </div>

                                <div class="sm:col-span-4">
                                    <label for="buyer_address" class="block text-sm font-medium leading-6 text-gray-900">Buyer Address</label>
                                    <input wire:model.live="buyer_address" id="buyer_address" name="buyer_address" type="text" class="mt-1 block w-full rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300" autocomplete="buyer_address" />
                                    <x-input-error class="mt-2" :messages="$errors->get('buyer_address')" />
                                </div>

                                <div class="sm:col-span-2">
                                    <label for="received_date" class="block text-sm font-medium leading-6 text-gray-900">Received Date</label>
                                    <input wire:model.live="received_date" id="received_date" name="received_date" type="date" class="mt-1 block w-full rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300" required />
                                    <x-input-error class="mt-2" :messages="$errors->get('received_date')" />
                                </div>

                                <div class="sm:col-span-3">
                                    <label for="delivery_id" class="block text-sm font-medium leading-6 text-gray-900">Delivery Service</label>
                                    <select wire:model.live="delivery_id" id="delivery_id" class="mt-2 block w-full rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 focus:ring-2 focus:ring-inset focus:ring-indigo-600 sm:text-sm">
                                        <option value="">Select Delivery (Optional)</option>
                                        @foreach($deliveries as $delivery)
                                            <option value="{{ $delivery->id }}">{{ $delivery->name }}</option>
                                        @endforeach
                                    </select>
                                    @error('delivery_id') <span class="text-red-600 text-sm mt-1">{{ $message }}</span> @enderror
                                </div>

                                <div class="sm:col-span-3">
                                    <label for="delivery_cost" class="block text-sm font-medium leading-6 text-gray-900">Delivery Cost</label>
                                    <input type="number" step="0.01" wire:model.live="delivery_cost" id="delivery_cost" class="mt-2 block w-full rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300">
                                    @error('delivery_cost') <span class="text-red-600 text-sm mt-1">{{ $message }}</span> @enderror
                                </div>

                                <div class="sm:col-span-6">
                                    <label for="remark" class="block text-sm font-medium leading-6 text-gray-900">Remark</label>
                                    <textarea wire:model.live="remark" id="remark" name="remark" rows="3" class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm"></textarea>
                                    <x-input-error class="mt-2" :messages="$errors->get('remark')" />
                                </div>
                            </div>
                        </div>

                        <!-- Items Section -->
                        <div class="border-b border-gray-900/10 pb-6">
                            <h2 class="text-base font-semibold leading-7 text-gray-900">Items</h2>
                            <p class="mt-1 text-sm leading-6 text-gray-600">List of items in this invoice.</p>

                            <div class="mt-6">
                                <livewire:items-search wire:ignore /> {{-- Assuming you have an item search component --}}

                                <div class="mt-4 overflow-x-auto">
                                    <table class="min-w-full divide-y divide-gray-300">
                                        <thead>
                                            <tr>
                                                <th class="px-3 py-3.5 text-left text-sm font-semibold text-gray-900">Item</th>
                                                <th class="px-3 py-3.5 text-left text-sm font-semibold text-gray-900">Code</th>
                                                <th class="px-3 py-3.5 text-left text-sm font-semibold text-gray-900">Quantity</th>
                                                <th class="px-3 py-3.5 text-left text-sm font-semibold text-gray-900">Price</th>
                                                <th class="px-3 py-3.5 text-left text-sm font-semibold text-gray-900">Subtotal</th>
                                                <th class="relative py-3.5 pl-3 pr-4 sm:pr-6"><span class="sr-only">Actions</span></th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-gray-200 bg-white">
                                            @forelse($invoiceItems as $index => $item)
                                                <tr>
                                                    <td class="whitespace-nowrap py-4 pl-4 pr-3 text-sm font-medium text-gray-900 sm:pl-6">{{ $item['name'] }}</td>
                                                    <td class="whitespace-nowrap px-3 py-4 text-sm text-gray-500">{{ $item['code'] }}</td>
                                                    <td class="whitespace-nowrap px-3 py-4 text-sm text-gray-500">
                                                        <input type="number" wire:model.live="invoiceItems.{{ $index }}.quantity" class="w-20 rounded-md border-gray-300 shadow-sm" min="1">
                                                        <x-input-error class="mt-2" :messages="$errors->get('invoiceItems.'.$index.'.quantity')" />
                                                    </td>
                                                    <td class="whitespace-nowrap px-3 py-4 text-sm text-gray-500">
                                                        <input type="number" step="0.01" wire:model.live="invoiceItems.{{ $index }}.each_price" class="w-24 rounded-md border-gray-300 shadow-sm">
                                                        <x-input-error class="mt-2" :messages="$errors->get('invoiceItems.'.$index.'.each_price')" />
                                                    </td>
                                                    <td class="whitespace-nowrap px-3 py-4 text-sm text-gray-500">{{ number_format($item['subtotal'], 2) }}</td>
                                                    <td class="relative whitespace-nowrap py-4 pl-3 pr-4 text-right text-sm font-medium sm:pr-6">
                                                        <button type="button" wire:click="removeItem({{ $index }})" class="text-red-600 hover:text-red-900">Remove</button>
                                                    </td>
                                                </tr>
                                            @empty
                                                <tr>
                                                    <td colspan="6" class="text-center py-4 text-sm text-gray-500">No items added yet.</td>
                                                </tr>
                                            @endforelse
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>

                        <!-- Totals Section -->
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-x-6 gap-y-8">
                            <div></div> {{-- Spacer --}}
                            <div class="sm:col-span-1 space-y-4">
                                <div class="flex justify-between text-base font-medium text-gray-900">
                                    <p>Total Price:</p>
                                    <p>{{ number_format($total_price, 2) }}</p>
                                </div>
                                <div>
                                    <x-input-label for="discount" :value="__('Discount')" />
                                    <x-text-input wire:model.live="discount" id="discount" name="discount" type="number" step="0.01" class="mt-1 block w-full" min="0" />
                                    <x-input-error class="mt-2" :messages="$errors->get('discount')" />
                                </div>
                                <div class="flex justify-between text-lg font-bold text-gray-900">
                                    <p>Net Total:</p>
                                    <p>{{ number_format($net_total, 2) }}</p>
                                </div>
                            </div>
                        </div>

                        <div class="flex items-center justify-end gap-x-6">
                            <a href="{{ route('invoices.list') }}" class="text-sm font-semibold leading-6 text-gray-900">Cancel</a>
                            <x-primary-button type="submit">{{ __('Update Invoice') }}</x-primary-button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
