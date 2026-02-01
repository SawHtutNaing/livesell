<div>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Edit Invoice') }} #{{ $invoice->invoice_number }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            @if (session()->has('success'))
                <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded relative mb-4" role="alert">
                    <span class="block sm:inline">{{ session('success') }}</span>
                </div>
            @endif

            @if ($invoice_type === 'sell')
                {{-- SELL INVOICE EDIT FORM --}}
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6 text-gray-900">
                        <form wire:submit.prevent="save" class="space-y-6">
                            <!-- Invoice Details -->
                            <div class="border-b border-gray-900/10 pb-6">
                                <div class="mt-6 grid grid-cols-1 gap-x-6 gap-y-8 sm:grid-cols-6">
                                    <div class="sm:col-span-3">
                                        <label for="buyer_name" class="block text-sm font-medium leading-6 text-gray-900">Customer Name</label>
                                        <input wire:model.live="buyer_name" id="buyer_name" type="text" class="mt-1 block w-full rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300" required />
                                        @error('buyer_name') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                                    </div>

                               <div class="sm:col-span-2">
    <label for="buyer_phone" class="block text-sm font-medium leading-6 text-gray-900">Customer Phone</label>
    <div class="relative">
        <input type="text" wire:model.live="buyer_phone" id="buyer_phone" class="mt-2 block w-full rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300">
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
    @error('buyer_phone') <span class="text-red-600 text-sm mt-1">{{ $message }}</span> @enderror
</div>
                                     <div class="sm:col-span-4">
                                        <label for="buyer_address" class="block text-sm font-medium leading-6 text-gray-900">Customer Address</label>
                                        <input wire:model.live="buyer_address" id="buyer_address" name="buyer_address" type="text" class="mt-1 block w-full rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300" autocomplete="buyer_address" />
                                        @error('buyer_address') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                                    </div>

                                    <div class="sm:col-span-2">
                                        <label for="received_date" class="block text-sm font-medium leading-6 text-gray-900">Received Date</label>
                                        <input wire:model.live="received_date" id="received_date" name="received_date" type="date" class="mt-1 block w-full rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300" required />
                                        @error('received_date') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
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

                                    <div class="sm:col-span-2">
                                        <label for="shop_id" class="block text-sm font-medium leading-6 text-gray-900">Shop</label>
                                        <select wire:model.live="shop_id" id="shop_id" class="mt-2 block w-full rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 focus:ring-2 focus:ring-inset focus:ring-indigo-600 sm:text-sm">
                                            <option value="">Select a shop</option>
                                            @foreach($shops as $shop)
                                                <option value="{{ $shop->id }}">{{ $shop->name }}</option>
                                            @endforeach
                                        </select>
                                        @error('shop_id') <span class="text-red-600 text-sm mt-1">{{ $message }}</span> @enderror
                                    </div>

                                    <div class="sm:col-span-2">
                                        <label for="order_status" class="block text-sm font-medium leading-6 text-gray-900">Order Status</label>
                                        <select wire:model.live="order_status" id="order_status" class="mt-2 block w-full rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 focus:ring-2 focus:ring-inset focus:ring-indigo-600 sm:text-sm">
                                            <option value="pending">Pending</option>
                                            <option value="completed">Completed</option>
                                        </select>
                                        @error('order_status') <span class="text-red-600 text-sm mt-1">{{ $message }}</span> @enderror
                                    </div>

                                    <div class="sm:col-span-2">
                                        <label for="transition_id" class="block text-sm font-medium leading-6 text-gray-900">Transition ID</label>
                                        <input type="text" wire:model.live="transition_id" id="transition_id" class="mt-2 block w-full rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300">
                                        @error('transition_id') <span class="text-red-600 text-sm mt-1">{{ $message }}</span> @enderror
                                    </div>

                                    <div class="sm:col-span-2">
                                        <label for="township_id" class="block text-sm font-medium leading-6 text-gray-900">Township</label>
                                        <select wire:model.live="township_id" id="township_id" class="mt-2 block w-full rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 focus:ring-2 focus:ring-inset focus:ring-indigo-600 sm:text-sm">
                                            <option value="">Select a township</option>
                                            @foreach($townships as $township)
                                                <option value="{{ $township->id }}">{{ $township->name }}</option>
                                            @endforeach
                                        </select>
                                        @error('township_id') <span class="text-red-600 text-sm mt-1">{{ $message }}</span> @enderror
                                    </div>

                                    <div class="sm:col-span-6">
                                        <label for="remark" class="block text-sm font-medium leading-6 text-gray-900">Remark</label>
                                        <textarea wire:model.live="remark" id="remark" rows="3" class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm"></textarea>
                                        @error('remark') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                                    </div>
                                </div>
                            </div>
                            <!-- Items Section -->
                            <div class="border-b border-gray-900/10 pb-6">
                                <livewire:items-search />
                                <div class="mt-4 -mx-4 -my-2 overflow-x-auto sm:-mx-6 lg:-mx-8">
                                    <div class="inline-block min-w-full py-2 align-middle sm:px-6 lg:px-8">
                                        <table class="min-w-full divide-y divide-gray-300">
                                            <!-- Table header -->
                                            <thead class="bg-gray-50">
                                                <tr>
                                                    <th class="py-3.5 pl-4 pr-3 text-left text-sm font-semibold text-gray-900 sm:pl-6">Item</th>
                                                    <th class="px-3 py-3.5 text-left text-sm font-semibold text-gray-900">Qty</th>
                                                    <th class="px-3 py-3.5 text-left text-sm font-semibold text-gray-900">Price</th>
                                                    <th class="px-3 py-3.5 text-left text-sm font-semibold text-gray-900">Subtotal</th>
                                                    <th class="relative py-3.5 pl-3 pr-4 sm:pr-6"></th>
                                                </tr>
                                            </thead>
                                            <!-- Table body -->
                                            <tbody class="divide-y divide-gray-200 bg-white">
                                                @forelse ($invoiceItems as $index => $item)
                                                    <tr wire:key="item-{{ $index }}">
                                                        <td class="py-4 pl-4 pr-3 text-sm font-medium text-gray-900 sm:pl-6">{{ $item['name'] }}</td>
                                                        <td><input type="number" wire:model.live="invoiceItems.{{ $index }}.quantity" class="w-full rounded"></td>
                                                        <td><input type="number" wire:model.live="invoiceItems.{{ $index }}.each_price" step="0.01" class="w-full rounded"></td>
                                                        <td>{{ number_format($item['subtotal'], 2) }}</td>
                                                        <td><button type="button" wire:click="removeItem({{ $index }})" class="text-red-600">Remove</button></td>
                                                    </tr>
                                                @empty
                                                    <tr><td colspan="5" class="text-center p-4">No items added.</td></tr>
                                                @endforelse
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                            <!-- Totals Section -->
                            <div class="flex justify-end mt-6">
                                <div class="w-full max-w-md space-y-4">
                                    <div class="flex justify-between"><p>Total:</p><p>{{ number_format($total_price, 2) }}</p></div>
                                    <div class="flex justify-between items-center"><p>Discount:</p><input type="number" wire:model.live="discount" class="w-1/2 rounded-md"></div>
                                    <div class="flex justify-between font-bold"><p>Net Total:</p><p>{{ number_format($net_total, 2) }}</p></div>
                                </div>
                            </div>
                            <div class="flex items-center justify-end gap-x-6 pt-6">
                                <a href="{{ route('invoices.list') }}" class="text-sm font-semibold">Cancel</a>
                                <button type="submit" class="rounded-md bg-indigo-600 px-3 py-2 text-sm text-white">Update Invoice</button>
                            </div>
                        </form>
                    </div>
                </div>
            @else
                {{-- RETURN INVOICE EDIT FORM --}}
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6 text-gray-900">
                        @if($originalInvoice)
                            <div class="border-b border-gray-900/10 pb-6">
                                <h2 class="text-base font-semibold leading-7 text-gray-900">Return Details for Original Invoice #{{ $originalInvoice->invoice_number }}</h2>
                                <p><strong>Customer:</strong> {{ $originalInvoice->buyer_name }}</p>
                                <p><strong>Phone:</strong> {{ $originalInvoice->buyer_phone }}</p>
                            </div>
                            <form wire:submit.prevent="save" class="space-y-6 mt-6">
                                <!-- Items -->
                                <div class="overflow-x-auto">
                                     <table class="min-w-full divide-y divide-gray-300">
                                        <thead class="bg-gray-50">
                                            <tr>
                                                <th class="py-3.5 pl-4 pr-3 text-left text-sm font-semibold text-gray-900">Item</th>
                                                <th class="px-3 py-3.5 text-left text-sm font-semibold text-gray-900">Sold Qty</th>
                                                <th class="px-3 py-3.5 text-left text-sm font-semibold text-gray-900">Return Qty</th>
                                                <th class="px-3 py-3.5 text-left text-sm font-semibold text-gray-900">Price</th>
                                                <th class="px-3 py-3.5 text-left text-sm font-semibold text-gray-900">Total</th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-gray-200 bg-white">
                                            @foreach ($returnItems as $index => $item)
                                                <tr wire:key="return-item-{{ $index }}">
                                                    <td class="py-4 pl-4 pr-3 text-sm font-medium text-gray-900">{{ $item['item_name'] }}</td>
                                                    <td class="px-3 py-4 text-sm">{{ $item['original_quantity'] }}</td>
                                                    <td><input type="number" wire:model.live="returnItems.{{ $index }}.return_quantity" class="w-full rounded-md" max="{{ $item['original_quantity'] }}"></td>
                                                    <td class="px-3 py-4 text-sm">{{ number_format($item['price'], 2) }}</td>
                                                    <td class="px-3 py-4 text-sm">{{ number_format($item['total'], 2) }}</td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                                <!-- Totals -->
                                 <div class="mt-6 flex justify-end">
                                    <div class="w-full max-w-md space-y-2">
                                        <div class="flex justify-between"><p>Return Subtotal:</p><p>{{ number_format($total_price, 2) }}</p></div>
                                        <div class="flex justify-between items-center"><p>Discount:</p><input type="number" step="0.01" wire:model.live="discount" id="discount" class="w-1/2 rounded-md"></div>
                                        <div class="flex justify-between items-center"><p>Lost/Damaged:</p><input type="number" step="0.01" wire:model.live="lost_amount" id="lost_amount" class="w-1/2 rounded-md"></div>
                                        <div class="flex justify-between font-bold text-lg"><p>Net Refund:</p><p>{{ number_format($net_total, 2) }}</p></div>
                                    </div>
                                </div>
                                <!-- Remark -->
                                <div class="sm:col-span-6">
                                    <label for="remark" class="block text-sm font-medium leading-6 text-gray-900">Remark</label>
                                    <textarea wire:model.live="remark" id="remark" rows="3" class="mt-1 block w-full rounded-md"></textarea>
                                </div>
                                <div class="flex items-center justify-end gap-x-6 pt-6">
                                    <a href="{{ route('invoices.list') }}" class="text-sm font-semibold">Cancel</a>
                                    <button type="submit" class="rounded-md bg-yellow-600 px-3 py-2 text-sm text-white">Update Return</button>
                                </div>
                            </form>
                        @else
                            <p class="text-red-500">Could not find the original invoice for this return.</p>
                        @endif
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>

