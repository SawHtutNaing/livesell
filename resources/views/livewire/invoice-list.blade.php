<div>
    <div class="p-4 sm:p-6 lg:p-8">
        <div class="sm:flex sm:items-center">
            <div class="sm:flex-auto">
                <h1 class="text-base font-semibold leading-6 text-gray-900">Invoices</h1>
                <p class="mt-2 text-sm text-gray-700">A list of all the invoices.</p>
            </div>
            <div class="mt-4 sm:ml-16 sm:mt-0 sm:flex-none">
                @can('manage-invoices')
                <a href="{{ route('invoices.create') }}" class="inline-flex items-center rounded-md bg-indigo-600 px-3 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600">
                    Create Sell Invoice
                </a>
                <a href="{{ route('invoices.return') }}" class="inline-flex items-center rounded-md bg-yellow-600 px-3 py-2 text-sm font-semibold text-white shadow-sm hover:bg-yellow-500 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-yellow-600 ml-2">
                    Create Return Invoice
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
            <div class="my-4 grid grid-cols-1 sm:grid-cols-2 md:grid-cols-5 gap-4">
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
                <button wire:click="export" class="rounded-md bg-green-600 px-3 py-2 text-sm font-semibold text-white shadow-sm hover:bg-green-500 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-green-600">Export to Excel</button>
                @endcan
            </div>
            <div class="-mx-4 -my-2 overflow-x-auto sm:-mx-6 lg:-mx-8">
                <div class="inline-block min-w-full py-2 align-middle sm:px-6 lg:px-8">
                    <div class="shadow-sm ring-1 ring-black ring-opacity-5 sm:rounded-lg">
                        <table class="min-w-full divide-y divide-gray-300">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th scope="col" class="py-3.5 pl-4 pr-3 text-left text-sm font-semibold text-gray-900 sm:pl-6">Invoice #</th>
                                    <th scope="col" class="px-3 py-3.5 text-left text-sm font-semibold text-gray-900">Type</th>
                                    <th scope="col" class="px-3 py-3.5 text-left text-sm font-semibold text-gray-900">Customer</th>
                                    <th scope="col" class="px-3 py-3.5 text-left text-sm font-semibold text-gray-900">Shop</th>
                                    <th scope="col" class="px-3 py-3.5 text-left text-sm font-semibold text-gray-900">Township</th>
                                    <th scope="col" class="px-3 py-3.5 text-left text-sm font-semibold text-gray-900">Order Status</th>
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
                                    <tr wire:key="{{ $invoice->id }}">
                                        <td class="whitespace-nowrap py-4 pl-4 pr-3 text-sm font-medium text-gray-900 sm:pl-6">{{ $invoice->invoice_number }}</td>
                                        <td class="whitespace-nowrap px-3 py-4 text-sm text-gray-500">
                                            <span class="inline-flex items-center rounded-md px-2 py-1 text-xs font-medium {{ $invoice->invoice_type === 'sell' ? 'bg-blue-50 text-blue-700 ring-1 ring-inset ring-blue-600/20' : 'bg-yellow-50 text-yellow-800 ring-1 ring-inset ring-yellow-600/20' }}">
                                                {{ ucfirst($invoice->invoice_type) }}
                                            </span>
                                        </td>
                                        <td class="whitespace-nowrap px-3 py-4 text-sm text-gray-500">{{ $invoice->buyer_name }}</td>
                                        <td class="whitespace-nowrap px-3 py-4 text-sm text-gray-500">{{ $invoice->shop->name ?? 'N/A' }}</td>
                                        <td class="whitespace-nowrap px-3 py-4 text-sm text-gray-500">{{ $invoice->township->name ?? 'N/A' }}</td>
                                        <td class="whitespace-nowrap px-3 py-4 text-sm text-gray-500">{{ ucfirst($invoice->order_status) }}</td>
                                        <td class="whitespace-nowrap px-3 py-4 text-sm text-gray-500">{{ $invoice->transition_id ?? 'N/A' }}</td>
                                        <td class="whitespace-nowrap px-3 py-4 text-sm text-gray-500">{{ $invoice->delivery->name ?? 'N/A' }}</td>
                                        <td class="whitespace-nowrap px-3 py-4 text-sm text-gray-500">{{ number_format($invoice->delivery_cost, 2) }}</td>
                                        <td class="whitespace-nowrap px-3 py-4 text-sm text-gray-500">{{ number_format($invoice->net_total, 2) }} {{ $settings->currency ?? 'ကျပ်' }}</td>
                                        <td class="whitespace-nowrap px-3 py-4 text-sm text-gray-500">{{ $invoice->seller->name }}</td>
                                        <td class="whitespace-nowrap px-3 py-4 text-sm text-gray-500">{{ $invoice->created_at->format('M d, Y') }}</td>
                                        @can('manage-invoices')
                                        <td class="px-3 py-4 text-sm">
                                            <button
                                                onclick="connectAndPrint({{ $invoice->id }})"
                                                class="inline-flex items-center rounded-md bg-indigo-600 px-2 py-1 text-white text-xs hover:bg-indigo-700 mr-2">
                                                <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path>
                                                </svg>
                                                Print
                                            </button>
                                            <button
                                                wire:click="prepareInvoicePrint({{ $invoice->id }})"
                                                class="inline-flex items-center rounded-md bg-green-600 px-2 py-1 text-white text-xs hover:bg-green-700 mr-2">
                                                <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                                                </svg>
                                                Preview
                                            </button>
                                            <a href="{{ route('invoices.edit', $invoice->id) }}" class="inline-flex items-center rounded-md bg-yellow-600 px-2 py-1 text-white text-xs hover:bg-yellow-700 mr-2">Edit</a>
                                            <button wire:click="delete({{ $invoice->id }})" wire:confirm="Are you sure you want to delete this invoice?" class="inline-flex items-center rounded-md bg-red-600 px-2 py-1 text-white text-xs hover:bg-red-700">Delete</button>
                                        </td>
                                        @endcan
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="13" class="whitespace-nowrap px-3 py-4 text-sm text-gray-500 text-center">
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
    let printerCharacteristic = null;
    let invoiceData = null;

    // Listen for Livewire event
    window.addEventListener('invoice-data-ready', event => {
        invoiceData = event.detail[0];
        previewInvoice();
    });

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

    function generateInvoiceCanvas() {
        const canvas = document.getElementById('invoiceCanvas');
        const ctx = canvas.getContext('2d');

        const width = 384;
        canvas.width = width;
        canvas.height = 1400;

        ctx.fillStyle = '#ffffff';
        ctx.fillRect(0, 0, canvas.width, canvas.height);
        ctx.fillStyle = '#000000';
        ctx.textAlign = 'center';

        let y = 20;

        // Invoice Header
        ctx.font = 'bold 24px Padauk, "Myanmar Text", Arial';
        ctx.fillText('INVOICE / ငွေတောင်းခံလွှာ', width / 2, y);
        y += 30;

        // Invoice Details
        ctx.font = '14px Padauk, "Myanmar Text", Arial';
        ctx.fillText('Invoice No: ' + invoiceData.invoice_number, width / 2, y);
        y += 20;
        ctx.fillText('Type: ' + invoiceData.invoice_type, width / 2, y);
        y += 25;

        // Divider
        ctx.beginPath();
        ctx.moveTo(20, y);
        ctx.lineTo(width - 20, y);
        ctx.stroke();
        y += 20;

        // Customer & Seller Info
        ctx.textAlign = 'left';
        ctx.font = 'bold 14px Padauk, "Myanmar Text", Arial';
        ctx.fillText('Customer/ ဝယ်သူ: ' + invoiceData.buyer_name, 20, y);
        y += 18;
        ctx.font = '12px Padauk, "Myanmar Text", Arial';
        ctx.fillText('Phone / ဖုန်း: ' + invoiceData.buyer_phone, 20, y);
        y += 18;
        ctx.fillText('Seller / ရောင်းသူ: ' + invoiceData.seller, 20, y);
        y += 18;
        ctx.fillText('Date / ရက်စွဲ: ' + invoiceData.date, 20, y);
        y += 25;

          ctx.fillText('Remark / မှတ်ချက်: ' + invoiceData.remark, 20, y);
        y += 25;

        // Items Header
        ctx.beginPath();
        ctx.moveTo(20, y);
        ctx.lineTo(width - 20, y);
        ctx.stroke();
        y += 20;

        ctx.font = 'bold 14px Padauk, "Myanmar Text", Arial';
        ctx.fillText('Item / ပစ္စည်း', 20, y);
        ctx.textAlign = 'right';
        ctx.fillText('Amount / စျေး', width - 20, y);
        y += 20;

        ctx.setLineDash([3, 3]);
        ctx.beginPath();
        ctx.moveTo(20, y);
        ctx.lineTo(width - 20, y);
        ctx.stroke();
        ctx.setLineDash([]);
        y += 20;

        // Items
        ctx.font = '14px Padauk, "Myanmar Text", Arial';
        invoiceData.items.forEach(item => {
            ctx.textAlign = 'left';
            ctx.fillText(`${item.name} x${item.qty}`, 20, y);
            y += 18;
            ctx.textAlign = 'right';
            ctx.fillText(item.total?.toLocaleString() + ' ' + (invoiceData.currency ?? 'ကျပ်'), width - 20, y);
            y += 22;
        });

        // Totals
        y += 10;
        ctx.setLineDash([3, 3]);
        ctx.beginPath();
        ctx.moveTo(20, y);
        ctx.lineTo(width - 20, y);
        ctx.stroke();
        ctx.setLineDash([]);
        y += 20;

        ctx.font = '14px Padauk, "Myanmar Text", Arial';
        ctx.textAlign = 'left';
        ctx.fillText('Subtotal / စုစုပေါင်း:', 20, y);
        ctx.textAlign = 'right';
        ctx.fillText(invoiceData.subtotal + ' ' + (invoiceData.currency ?? 'ကျပ်'), width - 20, y);
        y += 20;

        if (invoiceData.discount > 0) {
            ctx.textAlign = 'left';
            ctx.fillText('Discount / လျှော့စျေး:', 20, y);
            ctx.textAlign = 'right';
            ctx.fillText('-' + invoiceData.discount + ' ' + (invoiceData.currency ?? 'ကျပ်'), width - 20, y);
            y += 20;
        }

        if (invoiceData.tax > 0) {
            ctx.textAlign = 'left';
            ctx.fillText('Tax / အခွန်:', 20, y);
            ctx.textAlign = 'right';
            ctx.fillText(invoiceData.tax?.toLocaleString() + ' ' + (invoiceData.currency ?? 'ကျပ်'), width - 20, y);
            y += 20;
        }

        y += 5;
        ctx.beginPath();
        ctx.moveTo(20, y);
        ctx.lineTo(width - 20, y);
        ctx.lineWidth = 2;
        ctx.stroke();
        ctx.lineWidth = 1;
        y += 25;

        ctx.font = 'bold 20px Padauk, "Myanmar Text", Arial';
        ctx.textAlign = 'left';
        ctx.fillText('Total / ပေးရန်:', 20, y);
        ctx.textAlign = 'right';
        ctx.fillText(invoiceData.total?.toLocaleString() + ' ' + (invoiceData.currency ?? 'ကျပ်'), width - 20, y);
        y += 35;

        // Footer
        ctx.font = '14px Padauk, "Myanmar Text", Arial';
        ctx.textAlign = 'center';
        ctx.fillText('Thank You! / ကျေးဇူးတင်ပါတယ်!', width / 2, y);
        y += 40;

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

    function previewInvoice() {
        const canvas = generateInvoiceCanvas();
        const dataUrl = canvas.toDataURL('image/png');

        const win = window.open('', '_blank');
        win.document.write('<html><head><title>Invoice Preview</title></head><body style="margin:0;padding:20px;background:#f0f0f0;"><img src="' + dataUrl + '" style="max-width:100%;box-shadow:0 4px 6px rgba(0,0,0,0.1);"/></body></html>');
    }

    async function connectAndPrint(invoiceId) {
        try {
            showModal('Connecting...', 'Please select your Zaywell printer');

            if (!navigator.bluetooth) {
                showModal('Error', 'Bluetooth not supported in this browser', true);
                return;
            }

            const device = await navigator.bluetooth.requestDevice({
                filters: [
                    { namePrefix: 'Zaywell' },
                    { namePrefix: 'Zywell' },
                    { namePrefix: 'POS' },
                    { namePrefix: 'Printer' },
                    { namePrefix: 'MTP' },
                    { namePrefix: 'BlueTooth' },
                    { namePrefix: 'RPP' },
                    { namePrefix: 'InnerPrinter' }
                ],
                optionalServices: [
                    '000018f0-0000-1000-8000-00805f9b34fb',
                    '0000fff0-0000-1000-8000-00805f9b34fb',
                    '49535343-fe7d-4ae5-8fa9-9fafd205e455'
                ]
            });

            showModal('Connecting...', 'Connecting to ' + device.name);

            const server = await device.gatt.connect();
            let service, characteristic;

            try {
                service = await server.getPrimaryService('000018f0-0000-1000-8000-00805f9b34fb');
                characteristic = await service.getCharacteristic('00002af1-0000-1000-8000-00805f9b34fb');
            } catch (e) {
                try {
                    service = await server.getPrimaryService('0000fff0-0000-1000-8000-00805f9b34fb');
                    characteristic = await service.getCharacteristic('0000fff2-0000-1000-8000-00805f9b34fb');
                } catch (e2) {
                    service = await server.getPrimaryService('49535343-fe7d-4ae5-8fa9-9fafd205e455');
                    characteristic = await service.getCharacteristic('49535343-8841-43f4-a8d4-ecbe34729bb3');
                }
            }

            printerCharacteristic = characteristic;

            showModal('Loading...', 'Loading invoice data...');

            // Trigger Livewire to prepare data
            Livewire.dispatch('printInvoice', { invoiceId: invoiceId });

            // Wait for invoice data to be ready
            setTimeout(() => {
                if (invoiceData) {
                    printInvoiceCanvas();
                }
            }, 500);

        } catch (error) {
            showModal('Error', 'Failed to connect: ' + error.message, true);
        }
    }

    async function printInvoiceCanvas() {
        try {
            showModal('Printing...', 'Generating receipt image...');

            const canvas = generateInvoiceCanvas();
            const ctx = canvas.getContext('2d');
            const imageData = ctx.getImageData(0, 0, canvas.width, canvas.height);

            const width = canvas.width;
            const height = canvas.height;
            const bytesPerLine = Math.ceil(width / 8);

            showModal('Printing...', 'Sending data to printer...');

            // Initialize printer
            await printerCharacteristic.writeValue(new Uint8Array([0x1B, 0x40]));
            await new Promise(r => setTimeout(r, 100));

            // Set line spacing to 0 for precise control
            await printerCharacteristic.writeValue(new Uint8Array([0x1B, 0x33, 0x00]));

            for (let y = 0; y < height; y++) {
                let line = [];
                for (let x = 0; x < width; x += 8) {
                    let byte = 0;
                    for (let bit = 0; bit < 8; bit++) {
                        const px = x + bit;
                        if (px < width) {
                            const i = (y * width + px) * 4;
                            const avg = (imageData.data[i] + imageData.data[i + 1] + imageData.data[i + 2]) / 3;
                            if (avg < 128) byte |= (1 << (7 - bit));
                        }
                    }
                    line.push(byte);
                }

                const cmd = new Uint8Array([
                    0x1D, 0x76, 0x30, 0x00,
                    bytesPerLine & 0xff,
                    (bytesPerLine >> 8) & 0xff,
                    0x01, 0x00,
                    ...line
                ]);

                await printerCharacteristic.writeValue(cmd);

                if (y % 50 === 0) {
                    showModal('Printing...', `Progress: ${Math.round(y / height * 100)}%`);
                    await new Promise(r => setTimeout(r, 5));
                }
            }

            // Reset line spacing
            await printerCharacteristic.writeValue(new Uint8Array([0x1B, 0x32]));
            await new Promise(r => setTimeout(r, 200));

            // Feed paper
            await printerCharacteristic.writeValue(new Uint8Array([0x1B, 0x64, 0x05]));
            await new Promise(r => setTimeout(r, 300));

            // Cut paper
            await printerCharacteristic.writeValue(new Uint8Array([0x1D, 0x56, 0x41, 0x00]));

            showModal('Success!', 'Invoice printed successfully!', false);
            setTimeout(hideModal, 2000);

        } catch (error) {
            showModal('Error', 'Printing failed: ' + error.message, true);
        }
    }
</script>
@endpush
