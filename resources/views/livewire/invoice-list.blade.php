<div>
    <div class="p-4 sm:p-6 lg:p-8">
        <div class="sm:flex sm:items-center">
            <div class="sm:flex-auto">
                <h1 class="text-base font-semibold leading-6 text-gray-900">Invoices</h1>
                <p class="mt-2 text-sm text-gray-700">A list of all the invoices.</p>
            </div>
            <div class="mt-4 sm:ml-16 sm:mt-0 sm:flex-none flex flex-wrap gap-2">
                @can('manage-invoices')
                <a href="{{ route('invoices.create') }}" class="inline-flex items-center rounded-md bg-indigo-600 px-3 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600">
                    <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                    </svg>
                    Create Sell Invoice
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
                <input type="text" wire:model.live.debounce.300ms="itemCode" placeholder="Search by item code..." class="block w-full rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 focus:ring-2 focus:ring-inset focus:ring-indigo-600 sm:text-sm">
                <input type="text" wire:model.live.debounce.300ms="search" placeholder="Search by invoice number or buyer..." class="block w-full rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 focus:ring-2 focus:ring-inset focus:ring-indigo-600 sm:text-sm">
                <input type="date" wire:model.live="startDate" class="block w-full rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 focus:ring-2 focus:ring-inset focus:ring-indigo-600 sm:text-sm" title="Start Date">
                <input type="date" wire:model.live="endDate" class="block w-full rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 focus:ring-2 focus:ring-inset focus:ring-indigo-600 sm:text-sm" title="End Date">

                <select wire:model.live="shop_id" class="block w-full rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 focus:ring-2 focus:ring-inset focus:ring-indigo-600 sm:text-sm">
                    <option value="">All Shops</option>
                    @foreach($shops as $shop)
                        <option value="{{ $shop->id }}">{{ $shop->name }}</option>
                    @endforeach
                </select>

                <select wire:model.live="order_status" class="block w-full rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 focus:ring-2 focus:ring-inset focus:ring-indigo-600 sm:text-sm">
                    <option value="">All Statuses</option>
                    <option value="pending">Pending</option>
                    <option value="completed">Completed</option>
                </select>

                <select wire:model.live="township_id" class="block w-full rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 focus:ring-2 focus:ring-inset focus:ring-indigo-600 sm:text-sm">
                    <option value="">All Townships</option>
                    @foreach($townships as $township)
                        <option value="{{ $township->id }}">{{ $township->name }}</option>
                    @endforeach
                </select>

                @can('manage-invoices')
                <button wire:click="export" class="inline-flex items-center justify-center rounded-md bg-green-600 px-3 py-2 text-sm font-semibold text-white shadow-sm hover:bg-green-500 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-green-600">
                    <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                    </svg>
                    Export to Excel
                </button>
                @endcan
            </div>
            <div class="-mx-4 -my-2 overflow-x-auto sm:-mx-6 lg:-mx-8">
                <div class="inline-block min-w-full py-2 align-middle sm:px-6 lg:px-8">
                    <div class="shadow-sm ring-1 ring-black ring-opacity-5 sm:rounded-lg overflow-hidden">
                        <table class="min-w-full divide-y divide-gray-300">
                            <thead class="bg-gray-50 hidden sm:table-header-group">
                                <tr>
                                    <th scope="col" class="py-3.5 pl-4 pr-3 text-left text-sm font-semibold text-gray-900 sm:pl-6">Invoice #</th>
                                    <th scope="col" class="px-3 py-3.5 text-left text-sm font-semibold text-gray-900">Type</th>
                                    <th scope="col" class="px-3 py-3.5 text-left text-sm font-semibold text-gray-900">Customer</th>
                                    <th scope="col" class="px-3 py-3.5 text-left text-sm font-semibold text-gray-900">Shop</th>
                                    <th scope="col" class="px-3 py-3.5 text-left text-sm font-semibold text-gray-900">Township</th>
                                    <th scope="col" class="px-3 py-3.5 text-left text-sm font-semibold text-gray-900">Order Status</th>
                                    <th scope="col" class="px-3 py-3.5 text-left text-sm font-semibold text-gray-900">Payment</th>
                                    <th scope="col" class="px-3 py-3.5 text-left text-sm font-semibold text-gray-900">Transition ID</th>
                                    <th scope="col" class="px-3 py-3.5 text-left text-sm font-semibold text-gray-900">Delivery Service</th>
                                    <th scope="col" class="px-3 py-3.5 text-left text-sm font-semibold text-gray-900">Delivery Cost</th>
                                    <th scope="col" class="px-3 py-3.5 text-left text-sm font-semibold text-gray-900">Total</th>
                                    <th scope="col" class="px-3 py-3.5 text-left text-sm font-semibold text-gray-900">Seller</th>
                                    <th scope="col" class="px-3 py-3.5 text-left text-sm font-semibold text-gray-900">Date</th>
                                    @can('manage-invoices')
                                    <th scope="col" class="px-3 py-3.5 text-left text-sm font-semibold text-gray-900">Actions</th>
                                    @endcan
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200 bg-white">
                                @forelse ($invoices as $invoice)
                                    <tr wire:key="{{ $invoice->id }}" class="block sm:table-row border-b sm:border-none last:border-none">
                                        <td data-label="Invoice #" class="block sm:table-cell whitespace-nowrap py-4 pl-4 pr-3 text-sm font-medium text-gray-900 sm:pl-6 before:content-[attr(data-label)] before:font-semibold before:text-gray-900 before:mr-2 before:block sm:before:hidden">{{ $invoice->invoice_number }}</td>
                                        <td data-label="Type" class="block sm:table-cell whitespace-nowrap px-3 py-4 text-sm text-gray-500 before:content-[attr(data-label)] before:font-semibold before:text-gray-900 before:mr-2 before:block sm:before:hidden">
                                            @if ($invoice->isRefund())
                                                <span class="inline-flex items-center rounded-md px-2 py-1 text-xs font-medium bg-red-50 text-red-700 ring-1 ring-inset ring-red-600/20">Refund</span>
                                                <span class="block text-xs text-gray-500 mt-1">for {{ $invoice->originalInvoice->invoice_number ?? '—' }}</span>
                                            @else
                                                <span class="inline-flex items-center rounded-md px-2 py-1 text-xs font-medium bg-blue-50 text-blue-700 ring-1 ring-inset ring-blue-600/20">Sell</span>
                                                @if ($invoice->refunds_count > 0)
                                                    <span class="block text-xs text-red-600 mt-1">Refunded {{ number_format($invoice->refunds_sum_net_total) }}</span>
                                                @endif
                                            @endif
                                        </td>
                                        <td data-label="Customer" class="block sm:table-cell whitespace-nowrap px-3 py-4 text-sm text-gray-500 before:content-[attr(data-label)] before:font-semibold before:text-gray-900 before:mr-2 before:block sm:before:hidden">{{ $invoice->buyer_name }}</td>
                                        <td data-label="Shop" class="block sm:table-cell whitespace-nowrap px-3 py-4 text-sm text-gray-500 before:content-[attr(data-label)] before:font-semibold before:text-gray-900 before:mr-2 before:block sm:before:hidden">{{ $invoice->shop->name ?? 'N/A' }}</td>
                                        <td data-label="Township" class="block sm:table-cell whitespace-nowrap px-3 py-4 text-sm text-gray-500 before:content-[attr(data-label)] before:font-semibold before:text-gray-900 before:mr-2 before:block sm:before:hidden">{{ $invoice->township->name ?? 'N/A' }}</td>
                                        <td data-label="Order Status" class="block sm:table-cell whitespace-nowrap px-3 py-4 text-sm text-gray-500 before:content-[attr(data-label)] before:font-semibold before:text-gray-900 before:mr-2 before:block sm:before:hidden">{{ ucfirst($invoice->order_status) }}</td>
                                        <td data-label="Payment" class="block sm:table-cell whitespace-nowrap px-3 py-4 text-sm text-gray-500 before:content-[attr(data-label)] before:font-semibold before:text-gray-900 before:mr-2 before:block sm:before:hidden">{{ $invoice->paymentType->name ?? 'N/A' }}</td>
                                        <td data-label="Transition ID" class="block sm:table-cell whitespace-nowrap px-3 py-4 text-sm text-gray-500 before:content-[attr(data-label)] before:font-semibold before:text-gray-900 before:mr-2 before:block sm:before:hidden">{{ $invoice->transition_id ?? 'N/A' }}</td>
                                        <td data-label="Delivery Service" class="block sm:table-cell whitespace-nowrap px-3 py-4 text-sm text-gray-500 before:content-[attr(data-label)] before:font-semibold before:text-gray-900 before:mr-2 before:block sm:before:hidden">{{ $invoice->delivery->name ?? 'N/A' }}</td>
                                        <td data-label="Delivery Cost" class="block sm:table-cell whitespace-nowrap px-3 py-4 text-sm text-gray-500 before:content-[attr(data-label)] before:font-semibold before:text-gray-900 before:mr-2 before:block sm:before:hidden">{{ number_format($invoice->delivery_cost, 2) }}</td>
                                        <td data-label="Total" class="block sm:table-cell whitespace-nowrap px-3 py-4 text-sm text-gray-500 before:content-[attr(data-label)] before:font-semibold before:text-gray-900 before:mr-2 before:block sm:before:hidden">{{ number_format($invoice->net_total, 2) }} {{ $settings->currency ?? 'ကျပ်' }}</td>
                                        <td data-label="Seller" class="block sm:table-cell whitespace-nowrap px-3 py-4 text-sm text-gray-500 before:content-[attr(data-label)] before:font-semibold before:text-gray-900 before:mr-2 before:block sm:before:hidden">{{ $invoice->seller->name }}</td>
                                        <td data-label="Date" class="block sm:table-cell whitespace-nowrap px-3 py-4 text-sm text-gray-500 before:content-[attr(data-label)] before:font-semibold before:text-gray-900 before:mr-2 before:block sm:before:hidden">{{ $invoice->created_at->format('M d, Y') }}</td>
                                        @can('manage-invoices')
                                        <td data-label="Actions" class="block sm:table-cell px-3 py-4 text-sm before:content-[attr(data-label)] before:font-semibold before:text-gray-900 before:mr-2 before:block sm:before:hidden">
                                            <div class="flex flex-wrap gap-2">
                                                <button wire:click="copyInvoice({{ $invoice->id }})" class="inline-flex items-center rounded-md bg-indigo-600 px-2 py-1 text-white text-xs font-semibold hover:bg-indigo-700 shadow-sm focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600">
                                                    <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"></path>
                                                    </svg>
                                                    Copy
                                                </button>
                                                <button
                                                    onclick="connectAndPrint({{ $invoice->id }})"
                                                    class="inline-flex items-center rounded-md bg-indigo-600 px-2 py-1 text-white text-xs font-semibold hover:bg-indigo-700 shadow-sm focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600">
                                                    <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path>
                                                    </svg>
                                                    Print
                                                </button>
                                                <button
                                                    wire:click="prepareInvoicePrint({{ $invoice->id }})"
                                                    class="inline-flex items-center rounded-md bg-green-600 px-2 py-1 text-white text-xs font-semibold hover:bg-green-700 shadow-sm focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-green-600">
                                                    <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                                                    </svg>
                                                    Preview
                                                </button>
                                                @unless ($invoice->isRefund())
                                                <a href="{{ route('invoices.refund', $invoice->id) }}" wire:navigate class="inline-flex items-center rounded-md bg-red-50 px-2 py-1 text-red-700 text-xs font-semibold ring-1 ring-inset ring-red-600/30 hover:bg-red-100 shadow-sm">
                                                    <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h10a5 5 0 015 5v2M3 10l5-5M3 10l5 5"></path>
                                                    </svg>
                                                    Refund
                                                </a>
                                                <a href="{{ route('invoices.edit', $invoice->id) }}" class="inline-flex items-center rounded-md bg-yellow-600 px-2 py-1 text-white text-xs font-semibold hover:bg-yellow-700 shadow-sm focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-yellow-600">
                                                    <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                                                    </svg>
                                                    Edit
                                                </a>
                                                @endunless
                                                <button wire:click="delete({{ $invoice->id }})" wire:confirm="Are you sure you want to delete this invoice?" class="inline-flex items-center rounded-md bg-red-600 px-2 py-1 text-white text-xs font-semibold hover:bg-red-700 shadow-sm focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-red-600">
                                                    <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                                                    </svg>
                                                    Delete
                                                </button>
                                            </div>
                                        </td>
                                        @endcan
                                    </tr>
                                @empty
                                    <tr>
                                        <td class="block sm:table-cell whitespace-nowrap px-3 py-4 text-sm text-gray-500 text-center">
                                            No invoices found.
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

    <!-- Hidden Canvas -->
    <canvas id="invoiceCanvas" style="position:absolute; left:-9999px;"></canvas>

    <!-- Status Modal -->
    <div id="statusModal" class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
        <div class="relative top-20 mx-auto p-5 border w-full max-w-md shadow-lg rounded-md bg-white md:w-96">
            <div class="mt-3 text-center">
                <div id="statusIcon" class="mx-auto flex items-center justify-center h-12 w-12 rounded-full bg-blue-100">
                    <svg class="h-6 w-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path>
                    </svg>
                </div>
                <h3 class="text-lg leading-6 font-medium text-gray-900 mt-2" id="statusTitle">Connecting...</h3>
                <div class="mt-2 px-7 py-3">
                    <p class="text-sm text-gray-500" id="statusMessage">Please wait...</p>
                </div>
                <div class="items-center px-4 py-3">
                    <button id="closeModal" class="hidden px-4 py-2 bg-gray-500 text-white text-base font-medium rounded-md w-full shadow-sm hover:bg-gray-600">
                        Close
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<link href="https://fonts.googleapis.com/css2?family=Padauk:wght@400;700&display=swap" rel="stylesheet">

<script>
    // Kept across wire:navigate visits, so a connected printer stays connected
    var printerDevice = window.printerDevice || null;
    var printerCharacteristic = window.printerCharacteristic || null;
    var invoiceData = null;

    // --- FIX: flag so the global 'invoice-data-ready' listener does NOT open a
    // preview tab while we are printing. Previously, pressing Print fired both
    // the print flow AND previewInvoice(), popping an unwanted window. ---
    var isPrinting = false;

    // Service/characteristic pairs used by Zywell / Zaywell / generic ESC-POS BLE printers.
    var SERVICE_MAP = [
        ['000018f0-0000-1000-8000-00805f9b34fb', '00002af1-0000-1000-8000-00805f9b34fb'],
        ['0000fff0-0000-1000-8000-00805f9b34fb', '0000fff2-0000-1000-8000-00805f9b34fb'],
        ['49535343-fe7d-4ae5-8fa9-9fafd205e455', '49535343-8841-43f4-a8d4-ecbe34729bb3'],
    ];

    // --- FIX: safely coerce Laravel decimal strings ("500.00") to real numbers ---
    function toNum(val) {
        if (val === null || val === undefined || val === '') return 0;
        const n = typeof val === 'string' ? parseFloat(val) : val;
        return isNaN(n) ? 0 : n;
    }

    // --- FIX: guarantee the Padauk webfont is fully loaded before we draw on canvas ---
    // Canvas does NOT wait for webfonts the way HTML does. If Padauk hasn't finished
    // downloading/parsing yet, the browser silently falls back to a system font with
    // different widths/heights — that's why layout looked "unstable" and varied by phone.
    var fontsReadyPromise = null;
    function ensureFontsLoaded() {
        if (!fontsReadyPromise) {
            // Padauk is split into Latin and Myanmar files. load() without sample text
            // only fetches the Latin file, so the first receipt drew Myanmar text in a
            // thinner fallback. The sample text makes it load both, regular and bold.
            const sample = 'ကခဂဃင ဆိုင်အမှတ် ၁၂၃ Invoice 0123';
            // allSettled + timeout: a font file that fails or is slow must never block
            // Preview or Print; we then draw with whatever font is available.
            const loads = Promise.allSettled([
                document.fonts.load('bold 30px Padauk', sample),
                document.fonts.load('30px Padauk', sample),
            ]).then(() => document.fonts.ready);
            fontsReadyPromise = Promise.race([loads, new Promise((resolve) => setTimeout(resolve, 3000))]);
        }
        return fontsReadyPromise;
    }

    // Listen for Livewire event (Preview button path only)
    // wire:navigate runs this script again on every visit; register the listener once.
    if (!window.__invoiceDataListener) {
        window.__invoiceDataListener = true;
        window.addEventListener('invoice-data-ready', event => {
            if (isPrinting) return; // print flow handles its own data
            invoiceData = event.detail[0];
            previewInvoice();
        });
    }

    function showModal(title, message, isError = false) {
        const modal = document.getElementById('statusModal');
        const titleEl = document.getElementById('statusTitle');
        const messageEl = document.getElementById('statusMessage');
        const iconEl = document.getElementById('statusIcon');
        const closeBtn = document.getElementById('closeModal');

        titleEl.textContent = title;
        messageEl.textContent = message;
        modal.classList.remove('hidden');

        if (isError) {
            iconEl.className = 'mx-auto flex items-center justify-center h-12 w-12 rounded-full bg-red-100';
            iconEl.innerHTML = '<svg class="h-6 w-6 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>';
            closeBtn.classList.remove('hidden');
        } else {
            iconEl.className = 'mx-auto flex items-center justify-center h-12 w-12 rounded-full bg-blue-100';
            closeBtn.classList.add('hidden');
        }
    }

    function hideModal() {
        document.getElementById('statusModal').classList.add('hidden');
    }

    document.getElementById('closeModal').addEventListener('click', hideModal);

    // Logo from Settings, loaded before drawing (see loadInvoiceLogo)
    var invoiceLogo = null;

    function loadInvoiceLogo(url) {
        return new Promise((resolve) => {
            if (!url) return resolve(null);
            const img = new Image();
            img.onload = () => resolve(img);
            img.onerror = () => resolve(null); // a missing logo must never block printing
            img.src = url;
        });
    }

    // Bounding box of the logo's visible pixels (not transparent, not near-white),
    // so a logo saved with wide empty margins is still drawn at a useful size.
    function logoContentRect(img) {
        const full = { x: 0, y: 0, w: img.naturalWidth, h: img.naturalHeight };
        try {
            const k = Math.min(1, 800 / Math.max(img.naturalWidth, img.naturalHeight));
            const w = Math.max(1, Math.round(img.naturalWidth * k));
            const h = Math.max(1, Math.round(img.naturalHeight * k));
            const c = document.createElement('canvas');
            c.width = w; c.height = h;
            const cctx = c.getContext('2d');
            cctx.drawImage(img, 0, 0, w, h);
            const d = cctx.getImageData(0, 0, w, h).data;

            let minX = w, minY = h, maxX = -1, maxY = -1;
            for (let py = 0; py < h; py++) {
                for (let px = 0; px < w; px++) {
                    const i = (py * w + px) * 4;
                    const blank = d[i + 3] < 16 || (d[i] > 245 && d[i + 1] > 245 && d[i + 2] > 245);
                    if (!blank) {
                        if (px < minX) minX = px;
                        if (px > maxX) maxX = px;
                        if (py < minY) minY = py;
                        if (py > maxY) maxY = py;
                    }
                }
            }
            if (maxX < 0) return full;

            const pad = 4;
            minX = Math.max(0, minX - pad); minY = Math.max(0, minY - pad);
            maxX = Math.min(w - 1, maxX + pad); maxY = Math.min(h - 1, maxY + pad);
            return { x: minX / k, y: minY / k, w: (maxX - minX + 1) / k, h: (maxY - minY + 1) / k };
        } catch (e) {
            return full;
        }
    }

    // Thermal printers only print black or white. Floyd–Steinberg dithering turns the
    // logo's colours and greys into dots, so it prints as a picture, not a black block.
    function ditherRegion(ctx, x, y, w, h) {
        const img = ctx.getImageData(x, y, w, h);
        const d = img.data;
        const lum = new Float32Array(w * h);
        for (let i = 0; i < w * h; i++) {
            lum[i] = 0.299 * d[i * 4] + 0.587 * d[i * 4 + 1] + 0.114 * d[i * 4 + 2];
        }
        for (let py = 0; py < h; py++) {
            for (let px = 0; px < w; px++) {
                const i = py * w + px;
                const value = lum[i] < 128 ? 0 : 255;
                const err = lum[i] - value;
                lum[i] = value;
                if (px + 1 < w) lum[i + 1] += err * 7 / 16;
                if (py + 1 < h) {
                    if (px > 0) lum[i + w - 1] += err * 3 / 16;
                    lum[i + w] += err * 5 / 16;
                    if (px + 1 < w) lum[i + w + 1] += err * 1 / 16;
                }
            }
        }
        for (let i = 0; i < w * h; i++) {
            d[i * 4] = d[i * 4 + 1] = d[i * 4 + 2] = lum[i];
            d[i * 4 + 3] = 255;
        }
        ctx.putImageData(img, x, y);
    }

    function generateInvoiceCanvas(forPrint = false) {
        const canvas = document.getElementById('invoiceCanvas');
        const ctx = canvas.getContext('2d');

        // For 80mm thermal printer
        const width = 576;
        canvas.width = width;
        canvas.height = 3500;

        ctx.fillStyle = '#ffffff';
        ctx.fillRect(0, 0, canvas.width, canvas.height);
        ctx.fillStyle = '#000000';

        let y = 0;
        const centerX = width / 2;
        const leftMargin = 30;
        const rightMargin = width - 30;
        const labelWidth = 150;
        const currencySymbol = invoiceData.currency || 'Ks';

        // ============ LOGO + HEADER (CENTERED) ============
        // Laid out top-down (textBaseline 'top'): each block starts a fixed gap below
        // the previous one, whatever its font size, so lines never crowd each other.
        ctx.textBaseline = 'top';
        y = 28;

        if (invoiceLogo && invoiceLogo.naturalWidth) {
            const src = logoContentRect(invoiceLogo); // skip empty margins inside the image
            const scale = Math.min(320 / src.w, 190 / src.h, 4);
            const logoW = Math.round(src.w * scale);
            const logoH = Math.round(src.h * scale);
            const logoX = Math.round(centerX - logoW / 2);
            const logoY = y;
            ctx.drawImage(invoiceLogo, src.x, src.y, src.w, src.h, logoX, logoY, logoW, logoH);
            if (forPrint) ditherRegion(ctx, logoX, logoY, logoW, logoH);
            y = logoY + logoH + 26;
        }

        // Long text shrinks to fit the paper width, and wraps if it still doesn't fit.
        const headerWidth = rightMargin - leftMargin;
        const hasText = (v) => v && v !== 'null' && String(v).trim() !== '';

        y += drawFittedCentered(ctx, invoiceData.shop_name || invoiceData.shop_title || '', centerX, y, headerWidth, 46, 32, 1.3);

        if (hasText(invoiceData.shop_description)) {
            y += 8 + drawFittedCentered(ctx, invoiceData.shop_description, centerX, y + 8, headerWidth, 30, 24, 1.45);
        }

        if (hasText(invoiceData.shop_address)) {
            y += 14 + drawFittedCentered(ctx, invoiceData.shop_address, centerX, y + 14, headerWidth, 27, 24, 1.5);
        }

        if (hasText(invoiceData.shop_phone)) {
            y += 10 + drawFittedCentered(ctx, invoiceData.shop_phone, centerX, y + 10, headerWidth, 30, 24, 1.35);
        }

        ctx.textBaseline = 'alphabetic';
        y += 30;

        // Separator line
        ctx.strokeStyle = '#000000';
        ctx.lineWidth = 2;
        ctx.beginPath();
        ctx.moveTo(leftMargin, y);
        ctx.lineTo(rightMargin, y);
        ctx.stroke();
        y += 45;

        // ============ INVOICE INFO SECTION (LEFT ALIGNED) ============
        ctx.textAlign = 'left';

        // Refund receipts say so clearly at the top
        if (invoiceData.is_refund) {
            ctx.textAlign = 'center';
            ctx.font = 'bold 34px Padauk, "Myanmar Text", Arial';
            ctx.fillText('ငွေပြန်အမ်း / REFUND', centerX, y);
            y += 44;
            if (invoiceData.original_invoice_number) {
                ctx.font = 'bold 27px Padauk, "Myanmar Text", Arial';
                ctx.fillText('for invoice ' + invoiceData.original_invoice_number, centerX, y);
                y += 48;
            }
            ctx.textAlign = 'left';
        }

        // Only Invoice, Date, Customer, Phone and Address are shown here.
        // Payment and Remark are printed under the Total; delivery cost is in the totals.
        ctx.font = 'bold 29px Padauk, "Myanmar Text", Arial';
        ctx.fillText('Invoice', leftMargin, y);
        ctx.fillText(invoiceData.invoice_number, leftMargin + labelWidth, y);
        y += 48;

        ctx.font = 'bold 29px Padauk, "Myanmar Text", Arial';
        ctx.fillText('Date', leftMargin, y);
        ctx.fillText(invoiceData.date, leftMargin + labelWidth, y);
        y += 48;

        // Hidden for now — uncomment to print the seller again.
        // ctx.font = 'bold 29px Padauk, "Myanmar Text", Arial';
        // ctx.fillText('Seller', leftMargin, y);
        // ctx.fillText(invoiceData.seller, leftMargin + labelWidth, y);
        // y += 48;

        ctx.font = 'bold 29px Padauk, "Myanmar Text", Arial';
        ctx.fillText('Customer', leftMargin, y);
        const buyerLines = wrapTextLeft(ctx, invoiceData.buyer_name || '', leftMargin + labelWidth, y, width - leftMargin - labelWidth - 30, 48);
        y += buyerLines * 48;

        if (invoiceData.buyer_phone && invoiceData.buyer_phone.trim() !== '') {
            ctx.font = 'bold 29px Padauk, "Myanmar Text", Arial';
            ctx.fillText('Phone', leftMargin, y);
            ctx.fillText(invoiceData.buyer_phone, leftMargin + labelWidth, y);
            y += 48;
        }

        if (invoiceData.buyer_address && invoiceData.buyer_address.trim() !== '') {
            ctx.font = 'bold 29px Padauk, "Myanmar Text", Arial';
            ctx.fillText('Address', leftMargin, y);
            const addressLines = wrapTextLeft(ctx, invoiceData.buyer_address, leftMargin + labelWidth, y, width - leftMargin - labelWidth - 30, 48);
            y += addressLines * 48;
        }

        // Hidden for now — uncomment to print the delivery service again.
        // if (invoiceData.delivery_name && invoiceData.delivery_name.trim() !== '') {
        //     ctx.font = 'bold 29px Padauk, "Myanmar Text", Arial';
        //     ctx.fillText('Delivery', leftMargin, y);
        //     ctx.fillText(invoiceData.delivery_name, leftMargin + labelWidth, y);
        //     y += 48;
        // }

        y += 25;

        // Separator
        ctx.strokeStyle = '#000000';
        ctx.lineWidth = 2;
        ctx.beginPath();
        ctx.moveTo(leftMargin, y);
        ctx.lineTo(rightMargin, y);
        ctx.stroke();
        y += 45;

        // ============ ITEMS SECTION (LEFT ALIGNED) ============
        ctx.textAlign = 'left';
        invoiceData.items.forEach((item, index) => {
            // Item name: 24px * 1.2 = 29px
            ctx.font = 'bold 29px Padauk, "Myanmar Text", Arial';
            const itemName = `${item.name}`;
            const itemLines = wrapTextLeft(ctx, itemName, leftMargin, y, width - 60, 48);
            y += itemLines * 48;

            // Qty x Price: 24px * 1.2 = 29px
            ctx.font = 'bold 29px Padauk, "Myanmar Text", Arial';
            const qtyPriceText = `${item.qty}  × ${toNum(item.price).toLocaleString()} ${currencySymbol}`;
            ctx.fillText(qtyPriceText, leftMargin, y);

            // Total on the right
            ctx.textAlign = 'right';
            ctx.font = 'bold 29px Padauk, "Myanmar Text", Arial';
            ctx.fillText(toNum(item.total).toLocaleString() + ' ' + currencySymbol, rightMargin, y);

            ctx.textAlign = 'left';
            y += 55;
        });

        y += 20;

        // ============ TOTALS SECTION ============

        // Separator
        ctx.strokeStyle = '#000000';
        ctx.lineWidth = 2;
        ctx.beginPath();
        ctx.moveTo(leftMargin, y);
        ctx.lineTo(rightMargin, y);
        ctx.stroke();
        y += 45;

        // Subtotal/Discount: 26px * 1.2 = 31px
        ctx.font = 'bold 31px Padauk, "Myanmar Text", Arial';

        ctx.textAlign = 'left';
        ctx.fillText('Subtotal:', leftMargin, y);
        ctx.textAlign = 'right';
        ctx.fillText(toNum(invoiceData.subtotal).toLocaleString() + ' ' + currencySymbol, rightMargin, y);
        y += 52;

        if (!invoiceData.is_refund) {
            ctx.textAlign = 'left';
            ctx.fillText('Discount:', leftMargin, y);
            ctx.textAlign = 'right';
            ctx.fillText(toNum(invoiceData.discount).toLocaleString() + ' ' + currencySymbol, rightMargin, y);
            y += 52;
        }

        // Delivery cost sits with the amounts so the Total adds up on paper
        const deliveryCostNum = toNum(invoiceData.delivery_cost);
        if (deliveryCostNum > 0) {
            ctx.textAlign = 'left';
            ctx.fillText('Delivery:', leftMargin, y);
            ctx.textAlign = 'right';
            ctx.fillText(deliveryCostNum.toLocaleString() + ' ' + currencySymbol, rightMargin, y);
            y += 52;
        }
        y += 6;

        // Final separator
        ctx.strokeStyle = '#000000';
        ctx.lineWidth = 3;
        ctx.beginPath();
        ctx.moveTo(leftMargin, y);
        ctx.lineTo(rightMargin, y);
        ctx.stroke();
        y += 50;

        // Grand Total: 32px * 1.2 = 38px
        ctx.font = 'bold 38px Padauk, "Myanmar Text", Arial';
        ctx.textAlign = 'left';
        ctx.fillText(invoiceData.is_refund ? 'Refund:' : 'Total:', leftMargin, y);
        ctx.textAlign = 'right';
        ctx.fillText(toNum(invoiceData.total).toLocaleString() + ' ' + currencySymbol, rightMargin, y);
        y += 62;

        // Payment and Remark, under the Total
        ctx.textAlign = 'left';
        if (invoiceData.payment_type) {
            ctx.font = 'bold 29px Padauk, "Myanmar Text", Arial';
            ctx.fillText('Payment', leftMargin, y);
            ctx.fillText(invoiceData.payment_type, leftMargin + labelWidth, y);
            y += 48;
        }

        if (invoiceData.remark && invoiceData.remark.trim() !== '') {
            ctx.font = 'bold 29px Padauk, "Myanmar Text", Arial';
            ctx.fillText('Remark', leftMargin, y);
            const remarkLines = wrapTextLeft(ctx, invoiceData.remark, leftMargin + labelWidth, y, width - leftMargin - labelWidth - 30, 48);
            y += remarkLines * 48;
        }
        y += 6;

        // Bottom separator
        ctx.strokeStyle = '#000000';
        ctx.lineWidth = 3;
        ctx.beginPath();
        ctx.moveTo(leftMargin, y);
        ctx.lineTo(rightMargin, y);
        ctx.stroke();
        y += 55;

        // ============ FOOTER (CENTERED) ============
        // 24px * 1.2 = 29px
        ctx.font = 'bold 29px Padauk, "Myanmar Text", Arial';
        ctx.textAlign = 'center';
        if (invoiceData.shop_thankyou_text && invoiceData.shop_thankyou_text.trim() !== '' && invoiceData.shop_thankyou_text !== 'null') {
            const thankYouLines = wrapTextLeft(ctx, invoiceData.shop_thankyou_text, leftMargin, y, width - 60, 48, true, centerX);
            y += thankYouLines * 48;
        } else {
            ctx.fillText('♥ ဝယ်ယူအားပေးမှုအတွက် ♥', centerX, y);
            y += 48;
            ctx.fillText('ကျေးဇူးတင်ပါတယ်', centerX, y);
            y += 48;
        }
        y += 45;

        // Trim canvas
        const trimmedCanvas = document.createElement('canvas');
        trimmedCanvas.width = width;
        trimmedCanvas.height = y;
        const trimmedCtx = trimmedCanvas.getContext('2d');
        trimmedCtx.fillStyle = '#ffffff';
        trimmedCtx.fillRect(0, 0, width, y);
        trimmedCtx.drawImage(canvas, 0, 0);

        return trimmedCanvas;
    }

    // Draws centred text, shrinking the font one pixel at a time (maxSize -> minSize)
    // until it fits maxWidth. If it still doesn't fit, it wraps onto more lines.
    // y is the first line's baseline. Returns the height used.
    function drawFittedCentered(ctx, text, centerX, y, maxWidth, maxSize, minSize, lineFactor) {
        const fontFor = (size) => `bold ${size}px Padauk, "Myanmar Text", Arial`;
        text = String(text).trim();
        let size = maxSize;
        ctx.font = fontFor(size);
        while (size > minSize && ctx.measureText(text).width > maxWidth) {
            size -= 1;
            ctx.font = fontFor(size);
        }

        const lineHeight = Math.round(size * lineFactor);
        const lines = splitToWidth(ctx, text, maxWidth);
        ctx.textAlign = 'center';
        lines.forEach((line, i) => ctx.fillText(line, centerX, y + i * lineHeight));

        return lines.length * lineHeight;
    }

    // Breaks text into lines no wider than maxWidth: at spaces first, and inside long
    // words (Myanmar text often has no spaces) between letter clusters.
    function splitToWidth(ctx, text, maxWidth) {
        const clusters = (word) => (window.Intl && Intl.Segmenter)
            ? Array.from(new Intl.Segmenter(undefined, { granularity: 'grapheme' }).segment(word), (g) => g.segment)
            : Array.from(word);
        const lines = [];
        let line = '';

        for (const word of text.split(' ')) {
            const candidate = line ? line + ' ' + word : word;
            if (ctx.measureText(candidate).width <= maxWidth) { line = candidate; continue; }
            if (line) { lines.push(line); line = ''; }
            if (ctx.measureText(word).width <= maxWidth) { line = word; continue; }
            for (const c of clusters(word)) {
                if (line && ctx.measureText(line + c).width > maxWidth) { lines.push(line); line = c; }
                else { line += c; }
            }
        }
        if (line) lines.push(line);

        return lines;
    }

    // Helper function to wrap text with left alignment (can also center)
    function wrapTextLeft(ctx, text, x, y, maxWidth, lineHeight, isCentered = false, centerX = 0) {
        const words = text.split(' ');
        let line = '';
        let lineCount = 0;

        const originalTextAlign = ctx.textAlign; // Store original alignment
        if (isCentered) {
            ctx.textAlign = 'center';
            x = centerX; // Use centerX for drawing
        }

        for (let i = 0; i < words.length; i++) {
            const testLine = line + words[i] + ' ';
            const metrics = ctx.measureText(testLine);

            if (metrics.width > maxWidth && i > 0) {
                // Draw previous line
                ctx.fillText(line.trim(), x, y + (lineCount * lineHeight));
                line = words[i] + ' ';
                lineCount++;
            } else {
                line = testLine;
            }
        }
        // Draw the last line
        ctx.fillText(line.trim(), x, y + (lineCount * lineHeight));
        lineCount++;

        ctx.textAlign = originalTextAlign; // Restore original alignment

        return lineCount;
    }

    // --- FIX: async + waits for fonts before drawing ---
    async function previewInvoice() {
        await ensureFontsLoaded();
        invoiceLogo = await loadInvoiceLogo(invoiceData.logo_url);
        const canvas = generateInvoiceCanvas();
        const dataUrl = canvas.toDataURL('image/png');

        const win = window.open('', '_blank');
        win.document.write('<html><head><title>Invoice Preview</title></head><body style="margin:0;padding:20px;background:#f0f0f0;"><img src="' + dataUrl + '" style="max-width:100%;box-shadow:0 4px 6px rgba(0,0,0,0.1);"/></body></html>');
    }

    // ============================================================
    // BLUETOOTH CONNECTION
    // ============================================================

    // --- FIX: Android's gatt.connect() often resolves BEFORE the link is stable.
    // Fast phones finish service discovery inside that window; slower ones lose the
    // link first and throw "GATT Server is disconnected. Cannot retrieve services."
    // We now retry, wait for the stack to settle, and verify the link is still up. ---
    async function gattConnectWithRetry(device, attempts = 4) {
        for (let i = 1; i <= attempts; i++) {
            try {
                const server = await device.gatt.connect();
                await sleep(600); // let the Android BLE stack settle
                if (!device.gatt.connected) throw new Error('Link dropped right after connect');
                return server;
            } catch (err) {
                if (i === attempts) throw err;
                try { device.gatt.disconnect(); } catch (e) {}
                showModal('Connecting...', `Retrying connection (${i}/${attempts})...`);
                await sleep(400 * i); // backoff
            }
        }
    }

    // --- FIX: re-check the link before EVERY service call, reconnect if it died,
    // and fall back to enumerating all services if none of the known UUIDs match. ---
    async function discoverCharacteristic(device, server) {
        for (const [serviceUuid, charUuid] of SERVICE_MAP) {
            try {
                if (!device.gatt.connected) server = await gattConnectWithRetry(device);
                const service = await server.getPrimaryService(serviceUuid);
                return await service.getCharacteristic(charUuid);
            } catch (e) {
                if (!device.gatt.connected) {
                    server = await gattConnectWithRetry(device);
                }
            }
        }

        // Last resort: find any writable characteristic on the device.
        if (!device.gatt.connected) server = await gattConnectWithRetry(device);
        const services = await server.getPrimaryServices();
        for (const service of services) {
            const chars = await service.getCharacteristics();
            for (const c of chars) {
                if (c.properties.write || c.properties.writeWithoutResponse) return c;
            }
        }
        throw new Error('No writable printer characteristic found');
    }

    async function connectAndPrint(invoiceId) {
        try {
            if (!navigator.bluetooth) {
                showModal('Error', 'This browser cannot print via Bluetooth. Please open this page in Google Chrome on Android.', true);
                return;
            }

            // --- FIX: reuse an existing live connection instead of re-prompting
            // and re-handshaking on every single print. ---
            if (!printerDevice || !printerDevice.gatt.connected || !printerCharacteristic) {
                showModal('Connecting...', 'Please select your Zaywell printer');

                printerDevice = await navigator.bluetooth.requestDevice({
                    filters: [
                        { namePrefix: 'Zaywell' },
                        { namePrefix: 'Zywell' },
                        { namePrefix: 'POS' },
                        { namePrefix: 'Printer' },
                        { namePrefix: 'MTP' },
                        { namePrefix: 'BlueTooth' },
                        { namePrefix: 'RPP' },
                        { namePrefix: 'InnerPrinter' },
                        { namePrefix: 'BRINT' }
                    ],
                    optionalServices: SERVICE_MAP.map(s => s[0])
                });

                printerDevice.addEventListener('gattserverdisconnected', () => {
                    printerCharacteristic = null;
                });

                showModal('Connecting...', 'Connecting to ' + printerDevice.name);

                const server = await gattConnectWithRetry(printerDevice);
                printerCharacteristic = await discoverCharacteristic(printerDevice, server);
            }

            showModal('Loading...', 'Loading invoice data...');

            // --- FIX: wait for the real invoice-data-ready event instead of a fixed
            // setTimeout. Slow phones were printing stale/blank data. ---
            isPrinting = true;
            invoiceData = null;

            const dataReady = new Promise((resolve) => {
                const handler = (event) => {
                    window.removeEventListener('invoice-data-ready', handler);
                    resolve(event.detail[0]);
                };
                window.addEventListener('invoice-data-ready', handler);
            });

            Livewire.dispatch('printInvoice', { invoiceId: invoiceId });

            const timeout = new Promise((_, reject) =>
                setTimeout(() => reject(new Error('Timed out waiting for invoice data')), 10000)
            );

            invoiceData = await Promise.race([dataReady, timeout]);

            await printInvoiceCanvas();

        } catch (error) {
            printerCharacteristic = null;
            showModal('Error', 'Failed to connect: ' + error.message, true);
        } finally {
            isPrinting = false;
        }
    }

    async function printInvoiceCanvas() {
        try {
            showModal('Printing...', 'Generating receipt image...');

            await ensureFontsLoaded();
            invoiceLogo = await loadInvoiceLogo(invoiceData.logo_url);

            const canvas = generateInvoiceCanvas(true);
            const ctx = canvas.getContext('2d');
            const imageData = ctx.getImageData(0, 0, canvas.width, canvas.height);

            const width = canvas.width;
            const height = canvas.height;
            const bytesPerLine = Math.ceil(width / 8);

            // --- FIX: build the ENTIRE receipt as ONE raster image command,
            // instead of one GS v 0 command per pixel row. ---
            // Threshold raised from 128 -> 160 so anti-aliased glyph edges resolve
            // to solid black instead of dropping out as gray (fixes "blurry"/thin text).
            const THRESHOLD = 160;

            const header = new Uint8Array([
                0x1D, 0x76, 0x30, 0x00,          // GS v 0, mode 0 (normal)
                bytesPerLine & 0xff,
                (bytesPerLine >> 8) & 0xff,
                height & 0xff,
                (height >> 8) & 0xff
            ]);

            const bodyLen = bytesPerLine * height;
            const fullPayload = new Uint8Array(header.length + bodyLen);
            fullPayload.set(header, 0);

            let offset = header.length;
            for (let y = 0; y < height; y++) {
                for (let x = 0; x < width; x += 8) {
                    let byte = 0;
                    for (let bit = 0; bit < 8; bit++) {
                        const px = x + bit;
                        if (px < width) {
                            const i = (y * width + px) * 4;
                            const avg = (imageData.data[i] + imageData.data[i + 1] + imageData.data[i + 2]) / 3;
                            const alpha = imageData.data[i + 3];
                            if (alpha > 0 && avg < THRESHOLD) byte |= (1 << (7 - bit));
                        }
                    }
                    fullPayload[offset++] = byte;
                }
            }

            showModal('Printing...', 'Sending data to printer...');

            // Initialize printer
            await bleWriteWithRetry(new Uint8Array([0x1B, 0x40])); // reset
            await sleep(150);
            await bleWriteWithRetry(new Uint8Array([0x1B, 0x33, 0x00])); // line spacing 0
            await sleep(50);

            // --- FIX: 496 bytes assumed a negotiated high MTU. Some phones never
            // negotiate past the 23-byte default and either throw or corrupt rows.
            // 180 is safe across every stack; the printer still reassembles the
            // single raster command above. ---
            const CHUNK_SIZE = 180;
            const totalChunks = Math.ceil(fullPayload.length / CHUNK_SIZE);

            for (let i = 0; i < totalChunks; i++) {
                const start = i * CHUNK_SIZE;
                const end = Math.min(start + CHUNK_SIZE, fullPayload.length);
                const chunk = fullPayload.slice(start, end);

                await bleWriteWithRetry(chunk);

                // Pacing so the printer buffer and BLE stack don't get overwhelmed.
                if (i % 8 === 0) {
                    await sleep(15);
                    showModal('Printing...', `Progress: ${Math.round((i / totalChunks) * 100)}%`);
                }
            }

            await sleep(200);

            // Reset line spacing
            await bleWriteWithRetry(new Uint8Array([0x1B, 0x32]));
            await sleep(200);

            // Feed paper
            await bleWriteWithRetry(new Uint8Array([0x1B, 0x64, 0x05]));
            await sleep(300);

            // Cut paper
            await bleWriteWithRetry(new Uint8Array([0x1D, 0x56, 0x41, 0x00]));

            showModal('Success!', 'Invoice printed successfully!', false);
            setTimeout(hideModal, 2000);

        } catch (error) {
            showModal('Error', 'Printing failed: ' + error.message, true);
        }
    }

    // --- FIX: retry helper now RECONNECTS if the link died mid-receipt, and uses
    // writeValueWithoutResponse when the characteristic supports it (much faster
    // and far less likely to stall on weak radios). ---
    async function bleWriteWithRetry(data, attempt = 1) {
        try {
            if (!printerDevice || !printerDevice.gatt.connected || !printerCharacteristic) {
                const server = await gattConnectWithRetry(printerDevice);
                printerCharacteristic = await discoverCharacteristic(printerDevice, server);
            }

            if (printerCharacteristic.properties.writeWithoutResponse) {
                await printerCharacteristic.writeValueWithoutResponse(data);
            } else {
                await printerCharacteristic.writeValue(data);
            }
        } catch (err) {
            if (attempt >= 4) throw err;
            await sleep(100 * attempt);
            return bleWriteWithRetry(data, attempt + 1);
        }
    }

    function sleep(ms) {
        return new Promise(resolve => setTimeout(resolve, ms));
    }
</script>
@endpush
