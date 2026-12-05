<div>
    <div>
        <div class="sm:flex sm:items-center">
            <div class="sm:flex-auto">
                <x-slot name="header"><h1 class="text-base font-semibold leading-6 text-gray-900">{{ __('Invoices') }}</h1></x-slot>
                <p class="mt-2 text-sm text-gray-700">{{ __('A list of all the invoices.') }}</p>
            </div>
            <div class="mt-4 sm:ml-16 sm:mt-0 sm:flex-none flex flex-wrap gap-2">
                @can('invoices.create')
                <a href="{{ route('invoices.create') }}" class="inline-flex items-center rounded-md bg-brand-500 px-3 py-2 text-sm font-semibold text-white shadow-sm hover:bg-brand-600 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600">
                    <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                    </svg>
                    {{ __('Create Sell Invoice') }}
                </a>

                @endcan
            </div>
        </div>

        @if (session()->has('success'))
            <div class="mt-4 rounded-md bg-green-50 p-4">
                <div class="flex">
                    <div class="flex-shrink-0">
                        <svg class="h-5 w-5 text-green-400" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.857-9.809a.75.75 0 00-1.214-.882l-3.483 4.79-1.88-1.88a.75.75 0 10-1.06 1.061l2.5 2.5a.75.75 0 001.06 0l4.00-5.5z" clip-rule="evenodd" />
                        </svg>
                    </div>
                    <div class="ml-3">
                        <p class="text-sm font-medium text-green-800">{{ session('success') }}</p>
                    </div>
                </div>
            </div>
        @endif

        <div class="mt-8 flow-root">
            <div class="my-4 grid grid-cols-1 gap-4 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 xl:grid-cols-7">
                <input type="text" wire:model.live.debounce.300ms="itemCode" placeholder="{{ __('Search by item code...') }}" class="block w-full rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 focus:ring-2 focus:ring-inset focus:ring-brand-500 sm:text-sm">
                <input type="text" wire:model.live.debounce.300ms="search" placeholder="{{ __('Search by invoice number or buyer...') }}" class="block w-full rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 focus:ring-2 focus:ring-inset focus:ring-brand-500 sm:text-sm">
                <input type="date" wire:model.live="startDate" class="block w-full rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 focus:ring-2 focus:ring-inset focus:ring-brand-500 sm:text-sm" title="{{ __('Start Date') }}">
                <input type="date" wire:model.live="endDate" class="block w-full rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 focus:ring-2 focus:ring-inset focus:ring-brand-500 sm:text-sm" title="{{ __('End Date') }}">

                <select wire:model.live="shop_id" class="block w-full rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 focus:ring-2 focus:ring-inset focus:ring-brand-500 sm:text-sm">
                    <option value="">{{ __('All Shops') }}</option>
                    @foreach($shops as $shop)
                        <option value="{{ $shop->id }}">{{ $shop->name }}</option>
                    @endforeach
                </select>

                <select wire:model.live="order_status" class="block w-full rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 focus:ring-2 focus:ring-inset focus:ring-brand-500 sm:text-sm">
                    <option value="">{{ __('All Statuses') }}</option>
                    <option value="pending">{{ __('Pending') }}</option>
                    <option value="completed">{{ __('Completed') }}</option>
                </select>
                <select wire:model.live="paymentStatus" class="block w-full rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 focus:ring-2 focus:ring-inset focus:ring-brand-500 sm:text-sm">
                    <option value="">{{ __('Paid and credit') }}</option>
                    <option value="credit">{{ __('Credit (still owed)') }}</option>
                </select>

                @can('invoices.list')
                <button wire:click="export" class="inline-flex items-center justify-center rounded-md bg-green-600 px-3 py-2 text-sm font-semibold text-white shadow-sm hover:bg-green-500 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-green-600">
                    <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                    </svg>
                    {{ __('Export to Excel') }}
                </button>
                @endcan
            </div>
            <div class="-mx-4 -my-2 overflow-x-auto sm:-mx-6 lg:-mx-8">
                <div class="inline-block min-w-full py-2 align-middle sm:px-6 lg:px-8">
                    <div class="shadow-sm ring-1 ring-black ring-opacity-5 sm:rounded-lg overflow-hidden">
                        <table class="min-w-full divide-y divide-gray-300">
                            <thead class="bg-gray-50 hidden sm:table-header-group">
                                <tr>
                                    <th scope="col" class="py-3.5 pl-4 pr-3 text-left text-sm font-semibold text-gray-900 sm:pl-6">{{ __('Invoice #') }}</th>
                                    <th scope="col" class="px-3 py-3.5 text-left text-sm font-semibold text-gray-900">{{ __('Type') }}</th>
                                    <th scope="col" class="px-3 py-3.5 text-left text-sm font-semibold text-gray-900">{{ __('Customer') }}</th>
                                    <th scope="col" class="px-3 py-3.5 text-left text-sm font-semibold text-gray-900">{{ __('Shop') }}</th>
                                    <th scope="col" class="px-3 py-3.5 text-left text-sm font-semibold text-gray-900">{{ __('Order Status') }}</th>
                                    <th scope="col" class="px-3 py-3.5 text-left text-sm font-semibold text-gray-900">{{ __('Payment') }}</th>
                                    <th scope="col" class="px-3 py-3.5 text-left text-sm font-semibold text-gray-900">{{ __('Transition ID') }}</th>
                                    <th scope="col" class="px-3 py-3.5 text-left text-sm font-semibold text-gray-900">{{ __('Delivery Service') }}</th>
                                    <th scope="col" class="px-3 py-3.5 text-left text-sm font-semibold text-gray-900">{{ __('Delivery Cost') }}</th>
                                    <th scope="col" class="px-3 py-3.5 text-left text-sm font-semibold text-gray-900">{{ __('Total') }}</th>
                                    <th scope="col" class="px-3 py-3.5 text-left text-sm font-semibold text-gray-900">{{ __('Seller') }}</th>
                                    <th scope="col" class="px-3 py-3.5 text-left text-sm font-semibold text-gray-900">{{ __('Date') }}</th>
                                    @can('invoices.list')
                                    <th scope="col" class="px-3 py-3.5 text-left text-sm font-semibold text-gray-900">{{ __('Actions') }}</th>
                                    @endcan
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200 bg-white">
                                @forelse ($invoices as $invoice)
                                    <tr wire:key="{{ $invoice->id }}" class="block sm:table-row border-b sm:border-none last:border-none">
                                        <td data-label="{{ __('Invoice #') }}" class="block sm:table-cell whitespace-nowrap py-4 pl-4 pr-3 text-sm font-medium text-gray-900 sm:pl-6 before:content-[attr(data-label)] before:font-semibold before:text-gray-900 before:mr-2 before:block sm:before:hidden">{{ $invoice->invoice_number }}</td>
                                        <td data-label="{{ __('Type') }}" class="block sm:table-cell whitespace-nowrap px-3 py-4 text-sm text-gray-500 before:content-[attr(data-label)] before:font-semibold before:text-gray-900 before:mr-2 before:block sm:before:hidden">
                                            @if ($invoice->isRefund())
                                                <span class="inline-flex items-center rounded-md px-2 py-1 text-xs font-medium bg-red-50 text-red-700 ring-1 ring-inset ring-red-600/20">{{ __('Refund') }}</span>
                                                <span class="block text-xs text-gray-500 mt-1">for {{ $invoice->originalInvoice->invoice_number ?? '—' }}</span>
                                            @else
                                                <span class="inline-flex items-center rounded-md px-2 py-1 text-xs font-medium bg-blue-50 text-blue-700 ring-1 ring-inset ring-blue-600/20">{{ __('Sell') }}</span>
                                                @if ($invoice->refunds_count > 0)
                                                    <span class="block text-xs text-red-600 mt-1">Refunded {{ number_format($invoice->refunds_sum_net_total) }}</span>
                                                @endif
                                            @endif
                                        </td>
                                        <td data-label="{{ __('Customer') }}" class="block sm:table-cell whitespace-nowrap px-3 py-4 text-sm text-gray-500 before:content-[attr(data-label)] before:font-semibold before:text-gray-900 before:mr-2 before:block sm:before:hidden">{{ $invoice->buyer_name }}</td>
                                        <td data-label="{{ __('Shop') }}" class="block sm:table-cell whitespace-nowrap px-3 py-4 text-sm text-gray-500 before:content-[attr(data-label)] before:font-semibold before:text-gray-900 before:mr-2 before:block sm:before:hidden">{{ $invoice->shop->name ?? 'N/A' }}</td>
                                        <td data-label="{{ __('Order Status') }}" class="block sm:table-cell whitespace-nowrap px-3 py-4 text-sm text-gray-500 before:content-[attr(data-label)] before:font-semibold before:text-gray-900 before:mr-2 before:block sm:before:hidden">{{ __(ucfirst($invoice->order_status)) }}</td>
                                        <td data-label="{{ __('Payment') }}" class="block sm:table-cell whitespace-nowrap px-3 py-4 text-sm text-gray-500 before:content-[attr(data-label)] before:font-semibold before:text-gray-900 before:mr-2 before:block sm:before:hidden">{{ $invoice->paymentType->name ?? 'N/A' }}</td>
                                        <td data-label="{{ __('Transition ID') }}" class="block sm:table-cell whitespace-nowrap px-3 py-4 text-sm text-gray-500 before:content-[attr(data-label)] before:font-semibold before:text-gray-900 before:mr-2 before:block sm:before:hidden">{{ $invoice->transition_id ?? 'N/A' }}</td>
                                        <td data-label="{{ __('Delivery Service') }}" class="block sm:table-cell whitespace-nowrap px-3 py-4 text-sm text-gray-500 before:content-[attr(data-label)] before:font-semibold before:text-gray-900 before:mr-2 before:block sm:before:hidden">{{ $invoice->delivery->name ?? 'N/A' }}</td>
                                        <td data-label="{{ __('Delivery Cost') }}" class="block sm:table-cell whitespace-nowrap px-3 py-4 text-sm text-gray-500 before:content-[attr(data-label)] before:font-semibold before:text-gray-900 before:mr-2 before:block sm:before:hidden">{{ number_format($invoice->delivery_cost, 2) }}</td>
                                        <td data-label="{{ __('Total') }}" class="block sm:table-cell whitespace-nowrap px-3 py-4 text-sm text-gray-500 before:content-[attr(data-label)] before:font-semibold before:text-gray-900 before:mr-2 before:block sm:before:hidden">{{ number_format($invoice->net_total, 2) }} {{ $settings->currency ?? 'ကျပ်' }}
                                            @if (! $invoice->isRefund() && ($owes = $invoice->balance()) > 0)
                                                <span class="block text-xs font-semibold text-amber-700 mt-1">{{ __('Owes :amount', ['amount' => number_format($owes)]) }}</span>
                                                @can('receivables.list')
                                                    @if ($invoice->buyer_id)
                                                        <a href="{{ route('receivables.index', ['buyer' => $invoice->buyer_id]) }}" wire:navigate class="text-xs font-medium text-indigo-600 hover:text-indigo-800">{{ __('Receive') }}</a>
                                                    @endif
                                                @endcan
                                            @endif
                                        </td>
                                        <td data-label="{{ __('Seller') }}" class="block sm:table-cell whitespace-nowrap px-3 py-4 text-sm text-gray-500 before:content-[attr(data-label)] before:font-semibold before:text-gray-900 before:mr-2 before:block sm:before:hidden">{{ $invoice->seller->name }}</td>
                                        <td data-label="{{ __('Date') }}" class="block sm:table-cell whitespace-nowrap px-3 py-4 text-sm text-gray-500 before:content-[attr(data-label)] before:font-semibold before:text-gray-900 before:mr-2 before:block sm:before:hidden">{{ $invoice->created_at->format('M d, Y') }}</td>
                                        @can('invoices.list')
                                        <td data-label="{{ __('Actions') }}" class="block sm:table-cell px-3 py-4 text-sm before:content-[attr(data-label)] before:font-semibold before:text-gray-900 before:mr-2 before:block sm:before:hidden">
                                            <div class="flex flex-wrap gap-2">
                                                @can('invoices.create')
                                                <button wire:click="copyInvoice({{ $invoice->id }})" class="inline-flex items-center rounded-md bg-brand-500 px-2 py-1 text-white text-xs font-semibold hover:bg-brand-600 shadow-sm focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600">
                                                    <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"></path>
                                                    </svg>
                                                    {{ __('Copy') }}
                                                </button>
                                                @endcan
                                                <button
                                                    onclick="connectAndPrint({{ $invoice->id }})" aria-label="{{ __('Bluetooth print') }}"
                                                    class="inline-flex items-center rounded-md bg-brand-500 px-2 py-1 text-white text-xs font-semibold hover:bg-brand-600 shadow-sm focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600">
                                                    <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path>
                                                    </svg>
                                                    {{ __('Bluetooth print') }}
                                                </button>
                                                <a href="{{ route('invoices.print', $invoice) }}"
                                                    class="inline-flex items-center rounded-md bg-green-600 px-2 py-1 text-white text-xs font-semibold hover:bg-green-700 shadow-sm focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-green-600">
                                                    <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                                                    </svg>
                                                    {{ __('Preview & print') }}
                                                </a>
                                                @unless ($invoice->isRefund())
                                                @can('invoices.create')
                                                <a href="{{ route('invoices.refund', $invoice->id) }}" wire:navigate class="inline-flex items-center rounded-md bg-red-50 px-2 py-1 text-red-700 text-xs font-semibold ring-1 ring-inset ring-red-600/30 hover:bg-red-100 shadow-sm">
                                                    <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h10a5 5 0 015 5v2M3 10l5-5M3 10l5 5"></path>
                                                    </svg>
                                                    {{ __('Refund') }}
                                                </a>
                                                @endcan
                                                @can('invoices.edit')
                                                <a href="{{ route('invoices.edit', $invoice->id) }}" class="inline-flex items-center rounded-md bg-yellow-600 px-2 py-1 text-white text-xs font-semibold hover:bg-yellow-700 shadow-sm focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-yellow-600">
                                                    <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                                                    </svg>
                                                    {{ __('Edit') }}
                                                </a>
                                                @endcan
                                                @endunless
                                                @can('invoices.delete')
                                                <button wire:click="delete({{ $invoice->id }})" class="inline-flex items-center rounded-md bg-red-600 px-2 py-1 text-white text-xs font-semibold hover:bg-red-700 shadow-sm focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-red-600">
                                                    <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                                                    </svg>
                                                    {{ __('Delete') }}
                                                </button>
                                                @endcan
                                            </div>
                                        </td>
                                        @endcan
                                    </tr>
                                @empty
                                    <tr>
                                        <td class="block sm:table-cell whitespace-nowrap px-3 py-4 text-sm text-gray-500 text-center">
                                            {{ __('No invoices found.') }}
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <div class="mt-4">
                {{ $invoices->links() }}
            </div>
        </div>
    </div>

    @include('partials.invoice-print-tools')
</div>

@push('scripts')
@include('partials.invoice-print-script')
@endpush
