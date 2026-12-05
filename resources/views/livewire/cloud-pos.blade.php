<div>
    <!DOCTYPE html>
<html lang="my">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cloud POS - Myanmar</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Padauk:wght@400;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Padauk', 'Myanmar Text', 'Pyidaungsu', sans-serif;
        }

        /* Hidden canvas for receipt generation */
        #receiptCanvas {
            position: absolute;
            left: -9999px;
            top: 0;
        }
    </style>
    @livewireStyles
</head>
<body class="bg-gradient-to-br from-blue-50 to-indigo-100">
    <!-- Hidden Canvas for Receipt Generation -->
    <canvas id="receiptCanvas"></canvas>

    <div class="min-h-screen p-6">
        <div class="max-w-6xl mx-auto">
            <!-- Header -->
            <div class="bg-white rounded-lg shadow-lg p-6 mb-6">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <div class="bg-brand-500 p-3 rounded-lg">
                            <svg class="w-8 h-8 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"></path>
                            </svg>
                        </div>
                        <div>
                            <x-slot name="header"><h1 class="text-3xl font-bold text-gray-800">Cloud POS System</h1></x-slot>
                            <p class="text-gray-600">Canvas-Based Myanmar Printing</p>
                        </div>
                    </div>
                    <div class="flex items-center gap-2">
                        <svg class="w-6 h-6 text-green-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.111 16.404a5.5 5.5 0 017.778 0M12 20h.01m-7.08-7.071c3.904-3.905 10.236-3.905 14.141 0M1.394 9.393c5.857-5.857 15.355-5.857 21.213 0"></path>
                        </svg>
                        <span class="text-sm text-gray-600">အွန်လိုင်း</span>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <!-- Left Panel - Cart -->
                <div class="bg-white rounded-lg shadow-lg p-6">
                    <h2 class="text-2xl font-bold text-gray-800 mb-4">လက်ရှိအော်ဒါ</h2>

                    <div class="space-y-3 mb-6">
                        @foreach($cart as $item)
                        <div class="flex justify-between items-center p-3 bg-gray-50 rounded">
                            <div>
                                <p class="font-semibold text-gray-800">{{ $item['name'] }}</p>
                                <p class="text-sm text-gray-600">အရေအတွက်: {{ $item['qty'] }}</p>
                            </div>
                            <p class="font-bold text-indigo-600">
                                {{ number_format($item['price'] * $item['qty']) }} {{ $settings->currency ?? 'ကျပ်' }}
                            </p>
                        </div>
                        @endforeach
                    </div>

                    <div class="border-t pt-4 space-y-2">
                        <div class="flex justify-between text-gray-700">
                            <span>စုစုပေါင်း:</span>
                            <span>{{ number_format($this->subtotal) }} {{ $settings->currency ?? 'ကျပ်' }}</span>
                        </div>
                        @if($printSettings['taxRate'] > 0)
                        <div class="flex justify-between text-gray-700">
                            <span>အခွန် ({{ $printSettings['taxRate'] * 100 }}%):</span>
                            <span>{{ number_format($this->tax) }} {{ $settings->currency ?? 'ကျပ်' }}</span>
                        </div>
                        @endif
                        <div class="flex justify-between text-xl font-bold text-gray-900">
                            <span>ပေးရန်:</span>
                            <span>{{ number_format($this->total) }} {{ $settings->currency ?? 'ကျပ်' }}</span>
                        </div>
                    </div>
                </div>

                <!-- Right Panel - Printer Control -->
                <div class="bg-white rounded-lg shadow-lg p-6">
                    <h2 class="text-2xl font-bold text-gray-800 mb-4">ပရင်တာထိန်းချုပ်မှု</h2>

                    <!-- Connection Status -->
                    <div class="mb-6 p-4 bg-gray-50 rounded-lg">
                        <div class="flex items-center justify-between mb-2">
                            <span class="font-semibold text-gray-700">ဘလူးတုသ် အခြေအနေ:</span>
                            <svg id="statusIcon" class="w-6 h-6 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                            </svg>
                        </div>
                        <p id="statusText" class="text-sm text-gray-600">မချိတ်ဆက်ရသေးပါ</p>
                    </div>

                    <!-- Print Settings Info -->
                    <div class="mb-6 p-4 bg-blue-50 rounded-lg border border-blue-200">
                        <div class="flex items-center gap-2 mb-3">
                            <svg class="w-5 h-5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                            </svg>
                            <h3 class="font-semibold text-gray-800">ပုံစံချိန်ညှိမှုများ</h3>
                        </div>
                        <div class="text-sm text-gray-700 space-y-1">
                            <p>• ဆိုင်အမည်: {{ $printSettings['storeName'] }}</p>
                            <p>• စက္ကူအကျယ်: 384px (58mm)</p>
                            <p>• Method: Canvas to PNG to Bitmap</p>
                            <p class="text-xs text-green-600 mt-2">✓ Perfect Myanmar font rendering!</p>
                        </div>
                    </div>

                    <!-- Action Buttons -->
                    <div class="space-y-3">
                        <button onclick="connectPrinter()" id="connectBtn"
                            class="w-full py-3 px-4 bg-brand-500 text-white rounded-lg font-semibold hover:bg-brand-600 flex items-center justify-center gap-2 transition">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.111 16.404a5.5 5.5 0 017.778 0M12 20h.01m-7.08-7.071c3.904-3.905 10.236-3.905 14.141 0M1.394 9.393c5.857-5.857 15.355-5.857 21.213 0"></path>
                            </svg>
                            ပရင်တာချိတ်ဆက်မယ်
                        </button>

                        <button onclick="previewReceipt()" id="previewBtn"
                            class="w-full py-3 px-4 bg-purple-600 text-white rounded-lg font-semibold hover:bg-purple-700 flex items-center justify-center gap-2 transition">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                            </svg>
                            ကြိုတင်ကြည့်မယ်
                        </button>

                        <button onclick="printReceipt()" id="printBtn" disabled
                            class="w-full py-3 px-4 bg-green-600 text-white rounded-lg font-semibold hover:bg-green-700 disabled:bg-gray-300 disabled:cursor-not-allowed flex items-center justify-center gap-2 transition">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path>
                            </svg>
                            ဘောက်ချာပုံနှိပ်မယ်
                        </button>
                    </div>

                    <!-- Status Message -->
                    <div id="statusMessage" class="mt-4 p-3 bg-yellow-50 border border-yellow-200 rounded-lg hidden">
                        <p class="text-sm text-yellow-800"></p>
                    </div>

                    <!-- Instructions -->
                    <div class="mt-6 p-4 bg-gray-50 rounded-lg text-sm text-gray-600">
                        <p class="font-semibold mb-2">အသုံးပြုပုံ:</p>
                        <ol class="list-decimal list-inside space-y-1">
                            <li>Zaywell ပရင်တာကို ဖွင့်ပေးပါ</li>
                            <li>Bluetooth ကို ဖွင့်ပါ</li>
                            <li>"ပရင်တာချိတ်ဆက်မယ်" ကို နှိပ်ပါ</li>
                            <li>"ကြိုတင်ကြည့်မယ်" နဲ့ စမ်းကြည့်ပါ</li>
                            <li>"ဘောက်ချာပုံနှိပ်မယ်" နဲ့ ပုံနှိပ်ပါ</li>
                        </ol>
                    </div>

                    <!-- Feature Info -->
                    <div class="mt-4 p-3 bg-green-50 border border-green-200 rounded-lg text-xs text-green-800">
                        <p><strong>✓ Canvas-Based Printing</strong></p>
                        <p>• Browser renders Myanmar fonts perfectly</p>
                        <p>• Converts to PNG → Bitmap</p>
                        <p>• 100% accurate Myanmar text!</p>
                    </div>
                </div>
            </div>

            <!-- Footer Info -->
            <div class="mt-6 bg-white rounded-lg shadow-lg p-4 text-center text-sm text-gray-600">
                <p>Cloud POS • Canvas Myanmar Rendering • Zaywell Thermal Printer</p>
                <p class="text-xs mt-1">Perfect Myanmar font rendering guaranteed!</p>
            </div>
        </div>
    </div>

    <script>
        let printerDevice = null;
        let printerCharacteristic = null;

        // Receipt data from Livewire
  const receiptData = {
    storeName: @json($printSettings['storeName']),
    storeAddress: @json($printSettings['storeAddress']),
    storePhone: @json($printSettings['storePhone']),
    items: @json($cart),
    currency: @json($printSettings['currency']),
    subtotal: {{ $this->subtotal }},
    tax: {{ $this->tax }},
    taxRate: {{ $printSettings['taxRate'] }},
    total: {{ $this->total }},
    footerText: @json($printSettings['footerText'])
};

        function showStatus(message, isError = false) {
            const statusDiv = document.getElementById('statusMessage');
            const statusP = statusDiv.querySelector('p');
            statusP.textContent = message;
            statusDiv.classList.remove('hidden');

            if (isError) {
                statusDiv.classList.remove('bg-yellow-50', 'border-yellow-200');
                statusDiv.classList.add('bg-red-50', 'border-red-200');
                statusP.classList.remove('text-yellow-800');
                statusP.classList.add('text-red-800');
            } else {
                statusDiv.classList.remove('bg-red-50', 'border-red-200');
                statusDiv.classList.add('bg-yellow-50', 'border-yellow-200');
                statusP.classList.remove('text-red-800');
                statusP.classList.add('text-yellow-800');
            }
        }

        function generateReceiptCanvas() {
            const canvas = document.getElementById('receiptCanvas');
            const ctx = canvas.getContext('2d');

            // Set canvas size (58mm = 384px)
            const width = 384;
            canvas.width = width;
            canvas.height = 1200; // Will trim later

            // White background
            ctx.fillStyle = '#ffffff';
            ctx.fillRect(0, 0, canvas.width, canvas.height);

            // Set Myanmar font
            ctx.fillStyle = '#000000';
            ctx.textAlign = 'center';

            let y = 20;

            // Store name (bold, large)
            ctx.font = 'bold 24px Padauk, "Myanmar Text"';
            ctx.fillText(receiptData.storeName, width / 2, y);
            y += 30;

            // Address & Phone
            ctx.font = '16px Padauk, "Myanmar Text"';
            ctx.fillText(receiptData.storeAddress, width / 2, y);
            y += 25;
            ctx.fillText(receiptData.storePhone, width / 2, y);
            y += 25;

            // Date
            const now = new Date().toLocaleString('en-US', { timeZone: 'Asia/Yangon' });
            ctx.fillText(now, width / 2, y);
            y += 30;

            // Divider line
            ctx.beginPath();
            ctx.moveTo(20, y);
            ctx.lineTo(width - 20, y);
            ctx.strokeStyle = '#000000';
            ctx.lineWidth = 2;
            ctx.stroke();
            y += 20;

            // Items header
            ctx.textAlign = 'left';
            ctx.font = 'bold 16px Padauk, "Myanmar Text"';
            ctx.fillText('ပစ္စည်း', 20, y);
            ctx.textAlign = 'right';
            ctx.fillText('စျေး', width - 20, y);
            y += 25;

            // Dashed line
            ctx.setLineDash([5, 3]);
            ctx.beginPath();
            ctx.moveTo(20, y);
            ctx.lineTo(width - 20, y);
            ctx.lineWidth = 1;
            ctx.stroke();
            ctx.setLineDash([]);
            y += 20;

            // Items
            ctx.font = '16px Padauk, "Myanmar Text"';
            receiptData.items.forEach(item => {
                ctx.textAlign = 'left';
                ctx.fillText(item.name + ' x' + item.qty, 20, y);
                y += 20;

                ctx.textAlign = 'right';
                const itemTotal = (item.price * item.qty).toLocaleString();
                ctx.fillText(itemTotal + ' ' + receiptData.currency, width - 20, y);
                y += 25;
            });

            // Divider
            ctx.setLineDash([5, 3]);
            ctx.beginPath();
            ctx.moveTo(20, y);
            ctx.lineTo(width - 20, y);
            ctx.stroke();
            ctx.setLineDash([]);
            y += 20;

            // Subtotal
            ctx.textAlign = 'left';
            ctx.fillText('စုစုပေါင်း:', 20, y);
            ctx.textAlign = 'right';
            ctx.fillText(receiptData.subtotal.toLocaleString() + ' ' + receiptData.currency, width - 20, y);
            y += 25;

            // Tax (if applicable)
            if (receiptData.taxRate > 0) {
                ctx.textAlign = 'left';
                ctx.fillText('အခွန် (' + (receiptData.taxRate * 100) + '%):', 20, y);
                ctx.textAlign = 'right';
                ctx.fillText(receiptData.tax.toLocaleString() + ' ' + receiptData.currency, width - 20, y);
                y += 25;
            }

            // Divider
            ctx.setLineDash([5, 3]);
            ctx.beginPath();
            ctx.moveTo(20, y);
            ctx.lineTo(width - 20, y);
            ctx.stroke();
            ctx.setLineDash([]);
            y += 20;

            // Total (bold, large)
            ctx.font = 'bold 20px Padauk, "Myanmar Text"';
            ctx.textAlign = 'left';
            ctx.fillText('ပေးရန်:', 20, y);
            ctx.textAlign = 'right';
            ctx.fillText(receiptData.total.toLocaleString() + ' ' + receiptData.currency, width - 20, y);
            y += 35;

            // Divider line
            ctx.setLineDash([]);
            ctx.beginPath();
            ctx.moveTo(20, y);
            ctx.lineTo(width - 20, y);
            ctx.lineWidth = 2;
            ctx.stroke();
            y += 25;

            // Footer
            ctx.font = '16px Padauk, "Myanmar Text"';
            ctx.textAlign = 'center';
            ctx.fillText(receiptData.footerText, width / 2, y);
            y += 40;

            // Trim canvas to actual content height
            const trimmedCanvas = document.createElement('canvas');
            trimmedCanvas.width = width;
            trimmedCanvas.height = y;
            const trimmedCtx = trimmedCanvas.getContext('2d');
            trimmedCtx.drawImage(canvas, 0, 0);

            return trimmedCanvas;
        }

        function previewReceipt() {
            const canvas = generateReceiptCanvas();
            const dataUrl = canvas.toDataURL('image/png');

            // Open in new window
            const win = window.open('', '_blank');
            win.document.write('<html><head><title>Receipt Preview</title></head><body style="margin:0;padding:20px;background:#f0f0f0;"><img src="' + dataUrl + '" style="max-width:100%;box-shadow:0 4px 6px rgba(0,0,0,0.1);"/></body></html>');
        }

        async function connectPrinter() {
            try {
                showStatus('ပရင်တာကို ချိတ်ဆက်နေပါသည်...');

                if (!navigator.bluetooth) {
                    showStatus('ဒီ browser မှာ Bluetooth မပံ့ပိုးပါ', true);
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

                const server = await device.gatt.connect();
                printerDevice = server;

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

                document.getElementById('connectBtn').disabled = true;
                document.getElementById('connectBtn').classList.add('bg-gray-300', 'cursor-not-allowed');
                document.getElementById('connectBtn').classList.remove('bg-brand-500', 'hover:bg-brand-600');
                document.getElementById('printBtn').disabled = false;

                document.getElementById('statusIcon').classList.remove('text-gray-400');
                document.getElementById('statusIcon').classList.add('text-green-500');
                document.getElementById('statusText').textContent = device.name + ' နဲ့ ချိတ်ဆက်ပြီးပါပြီ';

                showStatus('ချိတ်ဆက်မှု အောင်မြင်ပါသည်!');
            } catch (error) {
                showStatus('ချိတ်ဆက်မှု မအောင်မြင်ပါ: ' + error.message, true);
            }
        }

async function printReceipt() {
    if (!printerCharacteristic) {
        showStatus('ပရင်တာကို အရင်ချိတ်ဆက်ပါ', true);
        return;
    }

    try {
        showStatus('ဘောက်ချာ ပုံနှိပ်နေပါသည်...');

        const canvas = generateReceiptCanvas();
        const ctx = canvas.getContext('2d');
        const imageData = ctx.getImageData(0, 0, canvas.width, canvas.height);

        const width = canvas.width;
        const height = canvas.height;
        const threshold = 128;
        const bytesPerLine = Math.ceil(width / 8);
        const xL = bytesPerLine & 0xFF;
        const xH = (bytesPerLine >> 8) & 0xFF;
        const yL = 1 & 0xFF;  // Height 1 px per command
        const yH = (1 >> 8) & 0xFF;

        // ESC/POS init
        const initPrinter = new Uint8Array([0x1B, 0x40]);
        await printerCharacteristic.writeValue(initPrinter);
        await new Promise(r => setTimeout(r, 100));

        // Optional: Set line spacing to 0 for tight control (ESC 3 0)
        await printerCharacteristic.writeValue(new Uint8Array([0x1B, 0x33, 0x00]));

        for (let y = 0; y < height; y++) {
            let line = [];
            for (let x = 0; x < width; x += 8) {
                let byte = 0;
                for (let bit = 0; bit < 8; bit++) {
                    const px = x + bit;
                    if (px < width) {
                        const i = (y * width + px) * 4;
                        // Better grayscale: average RGB
                        const r = imageData.data[i];
                        const g = imageData.data[i + 1];
                        const b = imageData.data[i + 2];
                        const brightness = (r + g + b) / 3;
                        if (brightness < threshold) {
                            byte |= (1 << (7 - bit));  // MSB left
                        }
                    }
                }
                line.push(byte);
            }

            // GS v 0 m=0 (normal density)
            const cmd = new Uint8Array([0x1D, 0x76, 0x30, 0x00, xL, xH, yL, yH, ...line]);
            await printerCharacteristic.writeValue(cmd);

            // NO LF here! GS v 0 advances by y dots (1 dot)

            // Progress
            if (y % 20 === 0) {
                showStatus(`ပုံနှိပ်နေသည်... ${Math.round(y / height * 100)}%`);
                await new Promise(r => setTimeout(r, 5));
            }
        }

        // Reset line spacing (ESC 2 for default)
        await printerCharacteristic.writeValue(new Uint8Array([0x1B, 0x32]));

        // Feed and cut
        await new Promise(r => setTimeout(r, 200));
        await printerCharacteristic.writeValue(new Uint8Array([0x1B, 0x64, 0x05])); // Feed 5 lines
        await new Promise(r => setTimeout(r, 300));
        await printerCharacteristic.writeValue(new Uint8Array([0x1D, 0x56, 0x41, 0x00])); // Cut

        showStatus('ဘောက်ချာ ပုံနှိပ်ပြီးပါပြီ!');
    } catch (error) {
        showStatus('ပုံနှိပ်မှု မအောင်မြင်ပါ: ' + error.message, true);
    }
}
    </script>

    @livewireScripts
</body>
</html>

</div>
