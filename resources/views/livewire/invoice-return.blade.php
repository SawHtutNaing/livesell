<div>
    <div class="p-4 sm:p-6 lg:p-8">
        <div class="sm:flex sm:items-center">
            <div class="sm:flex-auto">
                <h1 class="text-base font-semibold leading-6 text-gray-900">Create Return Invoice</h1>
                <p class="mt-2 text-sm text-gray-700">Find an original invoice to process a return.</p>
            </div>
             <div class="mt-4 sm:ml-16 sm:mt-0 sm:flex-none">
                <a href="{{ route('invoices.list') }}" class="inline-flex items-center rounded-md bg-gray-600 px-3 py-2 text-sm font-semibold text-white shadow-sm hover:bg-gray-500">
                    Back to Invoice List
                </a>
            </div>
        </div>

        <form wire:submit.prevent="save">
            <div class="mt-8 bg-white p-6 rounded-lg shadow-md">
                <h2 class="text-lg font-medium leading-6 text-gray-900">Find Original Invoice</h2>
                <div class="mt-6 relative">
                    <label for="invoiceSearch" class="block text-sm font-medium leading-6 text-gray-900">Search by Invoice Number</label>
                    <input type="text" wire:model.live.debounce.300ms="invoiceSearch" wire:keyup="searchInvoice" id="invoiceSearch" class="mt-2 block w-full sm:w-1/2 rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300" autocomplete="off">
                    @error('invoiceSearch') <span class="text-red-600 text-sm mt-1">{{ $message }}</span> @enderror
                    
                    @if(count($foundInvoices) > 0)
                    <ul class="absolute z-10 mt-1 w-full sm:w-1/2 bg-white border border-gray-300 rounded-md shadow-lg">
                        @foreach($foundInvoices as $inv)
                            <li wire:click="selectInvoice({{ $inv->id }})" class="px-4 py-2 cursor-pointer hover:bg-gray-100">
                                {{ $inv->invoice_number }} - {{ $inv->buyer_name }} ({{ $inv->created_at->format('d/m/Y') }})
                            </li>
                        @endforeach
                    </ul>
                    @endif
                </div>
            </div>

            @if($originalInvoice)
            <div class="mt-8 bg-white p-6 rounded-lg shadow-md">
                <h2 class="text-lg font-medium leading-6 text-gray-900">Return Details for Invoice #{{ $originalInvoice->invoice_number }}</h2>
                <div class="mt-4 border-t border-gray-200 pt-4">
                    <p><strong>Buyer:</strong> {{ $originalInvoice->buyer_name }}</p>
                    <p><strong>Phone:</strong> {{ $originalInvoice->buyer_phone }}</p>
                    <p><strong>Original Sale Date:</strong> {{ $originalInvoice->created_at->format('M d, Y') }}</p>
                </div>
                 <div class="mt-6 -mx-4 -my-2 overflow-x-auto sm:-mx-6 lg:-mx-8">
                    <div class="inline-block min-w-full py-2 align-middle sm:px-6 lg:px-8">
                        <div class="shadow-sm ring-1 ring-black ring-opacity-5 sm:rounded-lg">
                            <table class="min-w-full divide-y divide-gray-300">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th scope="col" class="py-3.5 pl-4 pr-3 text-left text-sm font-semibold text-gray-900 sm:pl-6">Item</th>
                                        <th scope="col" class="px-3 py-3.5 text-left text-sm font-semibold text-gray-900">Sold Qty</th>
                                        <th scope="col" class="px-3 py-3.5 text-left text-sm font-semibold text-gray-900">Return Qty</th>
                                        <th scope="col" class="px-3 py-3.5 text-left text-sm font-semibold text-gray-900">Price</th>
                                        <th scope="col" class="px-3 py-3.5 text-left text-sm font-semibold text-gray-900">Total</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-200 bg-white">
                                    @foreach ($returnItems as $index => $item)
                                        <tr wire:key="return-item-{{ $index }}">
                                            <td class="whitespace-nowrap py-4 pl-4 pr-3 text-sm font-medium text-gray-900 sm:pl-6">
                                                {{ $item['item_name'] }}
                                            </td>
                                            <td class="whitespace-nowrap px-3 py-4 text-sm text-gray-500">
                                                {{ $item['original_quantity'] }} {{ $item['unit_name'] }}
                                            </td>
                                            <td class="whitespace-nowrap px-3 py-4 text-sm text-gray-500">
                                                <input type="number" wire:model.live="returnItems.{{ $index }}.return_quantity" class="block w-full rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 sm:text-sm" min="0" max="{{ $item['original_quantity'] }}">
                                            </td>
                                            <td class="whitespace-nowrap px-3 py-4 text-sm text-gray-500">{{ number_format($item['price'], 2) }}</td>
                                            <td class="whitespace-nowrap px-3 py-4 text-sm text-gray-500">{{ number_format($item['total'], 2) }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                 @error('returnItems') <span class="text-red-600 text-sm mt-1">{{ $message }}</span> @enderror

                <div class="mt-6 flex flex-col lg:flex-row lg:justify-between lg:items-start gap-6">
                    <div>
                        <div class="mt-4">
                            <label for="remark" class="block text-sm font-medium leading-6 text-gray-900">Remark</label>
                            <textarea wire:model.live="remark" id="remark" rows="3" class="mt-2 block w-full rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300"></textarea>
                        </div>
                    </div>
                    <div class="w-full lg:w-1/3">
                        <div class="flex justify-between py-2 border-b">
                            <span class="text-sm font-medium text-gray-700">Return Subtotal</span>
                            <span class="text-sm font-medium text-gray-900">{{ number_format($total_price, 2) }}</span>
                        </div>
                        <div class="flex justify-between py-2 border-b items-center">
                            <label for="discount" class="text-sm font-medium text-gray-700">Discount</label>
                            <input type="number" step="0.01" wire:model.live="discount" id="discount" class="block w-1/2 rounded-md border-0 py-1.5 text-right text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 sm:text-sm">
                        </div>
                        <div class="flex justify-between py-2 border-b items-center">
                            <label for="lost_amount" class="text-sm font-medium text-gray-700">Lost/Damaged</label>
                            <input type="number" step="0.01" wire:model.live="lost_amount" id="lost_amount" class="block w-1/2 rounded-md border-0 py-1.5 text-right text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 sm:text-sm">
                        </div>
                        <div class="flex justify-between py-2">
                            <span class="text-base font-semibold text-gray-900">Net Refund Amount</span>
                            <span class="text-base font-semibold text-gray-900">{{ number_format($net_total, 2) }}</span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="mt-6 flex items-center justify-end gap-x-6">
                <a href="{{ route('invoices.list') }}" class="text-sm font-semibold leading-6 text-gray-900">Cancel</a>
                <button type="submit" class="rounded-md bg-yellow-600 px-6 py-3 text-sm font-semibold text-white shadow-sm hover:bg-yellow-500 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-yellow-600">
                    Process Return
                </button>
            </div>
            @endif
        </form>
    </div>
</div>