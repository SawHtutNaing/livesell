<div>
    <div class="p-4 sm:p-6 lg:p-8">
        <div class="sm:flex sm:items-center">
            <div class="sm:flex-auto">
                <h1 class="text-base font-semibold leading-6 text-gray-900">Create Sell Invoice</h1>
                <p class="mt-2 text-sm text-gray-700">Fill out the form below to create a new sell invoice.</p>
            </div>
             <div class="mt-4 sm:ml-16 sm:mt-0 sm:flex-none">
                <a href="{{ route('invoices.list') }}" class="inline-flex items-center rounded-md bg-gray-600 px-3 py-2 text-sm font-semibold text-white shadow-sm hover:bg-gray-500">
                    Back to Invoice List
                </a>
            </div>
        </div>

        <form wire:submit.prevent="save">
            <div class="mt-8 bg-white p-6 rounded-lg shadow-md">
                <h2 class="text-lg font-medium leading-6 text-gray-900">Customer Information</h2>
                <div class="mt-6 grid grid-cols-1 gap-x-6 gap-y-8 sm:grid-cols-6">
                    <div class="sm:col-span-2">
                        <label for="invoice_number" class="block text-sm font-medium leading-6 text-gray-900">Invoice #</label>
                        <input type="text" readonly wire:model="invoice_number" id="invoice_number" class="mt-2 block w-full rounded-md border-0 py-1.5 bg-gray-100 text-gray-700 shadow-sm ring-1 ring-inset ring-gray-300">
                    </div>
                     <div class="sm:col-span-2">
                        <label for="buyer_name" class="block text-sm font-medium leading-6 text-gray-900">Customer Name</label>
                        <input type="text" wire:model.live="buyer_name" id="buyer_name" class="mt-2 block w-full rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300">
                        @error('buyer_name') <span class="text-red-600 text-sm mt-1">{{ $message }}</span> @enderror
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
                    <div class="sm:col-span-6">
                        <label for="buyer_address" class="block text-sm font-medium leading-6 text-gray-900">Customer Address</label>
                        <textarea wire:model.live="buyer_address" id="buyer_address" rows="2" class="mt-2 block w-full rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300"></textarea>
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
                </div>
            </div>

            <div class="mt-8 bg-white p-6 rounded-lg shadow-md">
                <h2 class="text-lg font-medium leading-6 text-gray-900">Invoice Items</h2>
       <div class="mt-6 -mx-4 -my-2 overflow-x-auto sm:-mx-6 lg:-mx-8">
    <div class="inline-block min-w-full py-2 align-middle sm:px-6 lg:px-8">
        <div class="shadow-sm ring-1 ring-black ring-opacity-5 sm:rounded-lg">

                            <table class="min-w-full  divide-y divide-gray-300">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th scope="col" class="py-3.5 pl-4 pr-3 text-left text-sm font-semibold text-gray-900 sm:pl-6">Item</th>
                                        <th scope="col" class="px-3 py-3.5 text-left text-sm font-semibold text-gray-900">Stock</th>
                                        <th scope="col" class="px-3 py-3.5 text-left text-sm font-semibold text-gray-900">Quantity</th>
                                        <th scope="col" class="px-3 py-3.5 text-left text-sm font-semibold text-gray-900">Price</th>
                                        <th scope="col" class="px-3 py-3.5 text-left text-sm font-semibold text-gray-900">Total</th>
                                        <th scope="col" class="relative py-3.5 pl-3 pr-4 sm:pr-6">
                                            <span class="sr-only">Actions</span>
                                        </th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-200 bg-white">
                                    @foreach ($invoiceItems as $index => $item)
                                        <tr wire:key="item-{{ $index }}">
                                           <td class="py-4 pl-4 pr-3 text-sm sm:pl-6">
    <div class="relative">
        <input type="text" wire:model.live.debounce.300ms="invoiceItems.{{ $index }}.search" class="block w-full rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 focus:ring-2 focus:ring-inset focus:ring-indigo-600 sm:text-sm" placeholder="Search by name or code">
        @if(!empty($item['searchResults']))
            <div class="absolute z-50 mt-1 left-0 right-0 bg-white shadow-lg rounded-md border border-gray-200 max-h-60 overflow-y-auto">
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
    @error('invoiceItems.'.$index.'.item_id') <span class="text-red-600 text-sm mt-1 block">{{ $message }}</span> @enderror
</td>
                                            <td class="whitespace-nowrap px-3 py-4 text-sm text-gray-500">
                                                <span class="font-medium">{{ $item['stock'] }}</span> {{ $item['unit_name'] }}
                                            </td>
                                            <td class="whitespace-nowrap px-3 py-4 text-sm text-gray-500">
                                                <input type="number" wire:model.live="invoiceItems.{{ $index }}.quantity" class="block w-20 sm:w-full rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 sm:text-sm" min="1" max="{{ $item['stock'] }}">
                                                 @error('invoiceItems.'.$index.'.quantity') <span class="text-red-600 text-sm mt-1 block">{{ $message }}</span> @enderror
                                            </td>
                                            <td class="whitespace-nowrap px-3 py-4 text-sm text-gray-500">
                                                <input type="number" step="0.01" wire:model.live="invoiceItems.{{ $index }}.price" class="block w-24 sm:w-full rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 sm:text-sm">
                                            </td>
                                            <td class="whitespace-nowrap px-3 py-4 text-sm font-medium text-gray-900">{{ number_format($item['total'], 2) }}</td>
                                            <td class="relative whitespace-nowrap py-4 pl-3 pr-4 text-right text-sm font-medium sm:pr-6">
                                                <button type="button" wire:click="removeItem({{ $index }})" class="text-red-600 hover:text-red-900 font-medium">
                                                    <span class="hidden sm:inline">Remove</span>
                                                    <span class="sm:hidden">&times;</span>
                                                </button>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="mt-4 flex flex-col lg:flex-row lg:justify-between lg:items-start gap-6">
                    <div class="w-full lg:w-2/3">
                        <button type="button" wire:click="addItem" class="rounded-md bg-green-600 px-3 py-2 text-sm font-semibold text-white shadow-sm hover:bg-green-500">+ Add Item</button>
                        <div class="mt-4">
                            <label for="remark" class="block text-sm font-medium leading-6 text-gray-900">Remark</label>
                            <textarea wire:model.live="remark" id="remark" rows="3" class="mt-2 block w-full rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300"></textarea>
                        </div>
                    </div>

                    <div class="w-full lg:w-1/3 bg-gray-50 p-4 rounded-lg">
                        <div class="flex justify-between py-2 border-b border-gray-300">
                            <span class="text-sm font-medium text-gray-700">Subtotal</span>
                            <span class="text-sm font-medium text-gray-900">{{ number_format($total_price, 2) }}</span>
                        </div>
                        <div class="flex justify-between py-2 border-b border-gray-300 items-center">
                            <label for="discount" class="text-sm font-medium text-gray-700">Discount</label>
                            <input type="number" step="0.01" wire:model.live="discount" id="discount" class="block w-28 rounded-md border-0 py-1.5 text-right text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 sm:text-sm">
                        </div>
                        <div class="flex justify-between py-2 border-b border-gray-300">
                            <span class="text-sm font-medium text-gray-700">Delivery Cost</span>
                            <span class="text-sm font-medium text-gray-900">{{ number_format($delivery_cost ?? 0, 2) }}</span>
                        </div>
                        <div class="flex justify-between py-3 mt-2">
                            <span class="text-base font-semibold text-gray-900">Net Total</span>
                            <span class="text-lg font-bold text-indigo-600">{{ number_format($net_total, 2) }}</span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="mt-6 flex flex-col sm:flex-row items-center justify-end gap-3 sm:gap-x-6">
                <a href="{{ route('invoices.list') }}" class="w-full sm:w-auto text-center text-sm font-semibold leading-6 text-gray-900 px-4 py-2 hover:text-gray-700">Cancel</a>
                <button type="submit" class="w-full sm:w-auto rounded-md bg-indigo-600 px-6 py-3 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600">
                    Save Invoice
                </button>
            </div>
        </form>
    </div>
</div>
