<!DOCTYPE html>
<html lang="my">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cloud POS - Myanmar</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        /* Local Myanmar Fonts */
        @font-face {
            font-family: 'Padauk';
            src: url('{{ asset('fonts/myanmar/Padauk-Regular.ttf') }}') format('truetype');
            font-weight: 400;
            font-style: normal;
        }

        @font-face {
            font-family: 'Padauk';
            src: url('{{ asset('fonts/myanmar/Padauk-Bold.ttf') }}') format('truetype');
            font-weight: 700;
            font-style: normal;
        }

        @font-face {
            font-family: 'Pyidaungsu';
            src: url('{{ asset('fonts/myanmar/Pyidaungsu-Regular.ttf') }}') format('truetype');
            font-weight: 400;
            font-style: normal;
        }

        @font-face {
            font-family: 'Myanmar3';
            src: url('{{ asset('fonts/myanmar/Myanmar3.ttf') }}') format('truetype');
            font-weight: 400;
            font-style: normal;
        }

        body {
            font-family: 'Padauk', 'Pyidaungsu', 'Myanmar3', 'Myanmar Text', sans-serif;
        }
    </style>
    @livewireStyles
</head>
<body class="bg-gradient-to-br from-blue-50 to-indigo-100">
    <div class="min-h-screen p-6">
        <div class="max-w-6xl mx-auto">
            <!-- Header -->
            <div class="bg-white rounded-lg shadow-lg p-6 mb-6">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <div class="bg-indigo-600 p-3 rounded-lg">
                            <svg class="w-8 h-8 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"></path>
                            </svg>
                        </div>
                        <div>
                            <h1 class="text-3xl font-bold text-gray-800">Cloud POS System</h1>
                            <p class="text-gray-600">Livewire • Zaywell Myanmar Printer</p>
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
                                {{ number_format($item['price'] * $item['qty']) }} ကျပ်
                            </p>
                        </div>
                        @endforeach
                    </div>

                    <div class="border-t pt-4 space-y-2">
                        <div class="flex justify-between text-gray-700">
                            <span>စုစုပေါင်း:</span>
                            <span>{{ number_format($this->subtotal) }} ကျပ်</span>
                        </div>
                        @if($printSettings['taxRate'] > 0)
                        <div class="flex justify-between text-gray-700">
                            <span>အခွန် ({{ $printSettings['taxRate'] * 100 }}%):</span>
                            <span>{{ number_format($this->tax) }} ကျပ်</span>
                        </div>
                        @endif
                        <div class="flex justify-between text-xl font-bold text-gray-900">
                            <span>ပေးရန်:</span>
                            <span>{{ number_format($this->total) }} ကျပ်</span>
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
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                            </svg>
                            <h3 class="font-semibold text-gray-800">ပုံစံချိန်ညှိမှုများ</h3>
                        </div>
                        <div class="text-sm text-gray-700 space-y-1">
                            <p>• ဆိုင်အမည်: {{ $printSettings['storeName'] }}</p>
                            <p>• စက္ကူအကျယ်: {{ $printSettings['paperWidth'] }} chars</p>
                            <p>• Encoding: {{ ucfirst($printSettings['encoding']) }}</p>
                            <p class="text-xs text-gray-500 mt-2">(Zaywell printers support Myanmar natively!)</p>
                        </div>
                    </div>

                    <!-- Action Buttons -->
                    <div class="space-y-3">
                        <button onclick="connectPrinter()" id="connectBtn"
                            class="w-full py-3 px-4 bg-indigo-600 text-white rounded-lg font-semibold hover:bg-indigo-700 flex items-center justify-center gap-2 transition">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.111 16.404a5.5 5.5 0 017.778 0M12 20h.01m-7.08-7.071c3.904-3.905 10.236-3.905 14.141 0M1.394 9.393c5.857-5.857 15.355-5.857 21.213 0"></path>
                            </svg>
                            ပရင်တာချိတ်ဆက်မယ်
                        </button>

                        <button onclick="printTest()" id="testBtn" disabled
                            class="w-full py-3 px-4 bg-blue-600 text-white rounded-lg font-semibold hover:bg-blue-700 disabled:bg-gray-300 disabled:cursor-not-allowed flex items-center justify-center gap-2 transition">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path>
                            </svg>
                            စမ်းသပ်ပုံနှိပ်မယ်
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
                            <li>Zaywell device ကို ရွေးပါ</li>
                            <li>စမ်းသပ်စာမျက်နှာ ပုံနှိပ်ကြည့်ပါ</li>
                        </ol>
                    </div>

                    <!-- Feature Info -->
                    <div class="mt-4 p-3 bg-green-50 border border-green-200 rounded-lg text-xs text-green-800">
                        <p><strong>✓ Native Myanmar Support</strong></p>
                        <p>• Direct text printing (no image conversion)</p>
                        <p>• Fast & efficient</p>
                        <p>• Works with Unicode & Zawgyi</p>
                    </div>
                </div>
            </div>

            <!-- Footer Info -->
            <div class="mt-6 bg-white rounded-lg shadow-lg p-4 text-center text-sm text-gray-600">
                <p>Cloud POS • Myanmar Text Support • Zaywell Thermal Printer</p>
                <p class="text-xs mt-1">Direct Myanmar font printing - No conversion needed!</p>
            </div>
        </div>
    </div>

    <script>
        let printerDevice = null;
        let printerCharacteristic = null;

        const receiptData = @json($this->generateReceipt());
        const testData = @json($this->generateTestReceipt());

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

                // Try different service UUIDs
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

                // Update UI
                document.getElementById('connectBtn').disabled = true;
                document.getElementById('connectBtn').classList.add('bg-gray-300', 'cursor-not-allowed');
                document.getElementById('connectBtn').classList.remove('bg-indigo-600', 'hover:bg-indigo-700');
                document.getElementById('testBtn').disabled = false;
                document.getElementById('printBtn').disabled = false;

                document.getElementById('statusIcon').classList.remove('text-gray-400');
                document.getElementById('statusIcon').classList.add('text-green-500');
                document.getElementById('statusText').textContent = device.name + ' နဲ့ ချိတ်ဆက်ပြီးပါပြီ';

                showStatus('ချိတ်ဆက်မှု အောင်မြင်ပါသည်!');
            } catch (error) {
                showStatus('ချိတ်ဆက်မှု မအောင်မြင်ပါ: ' + error.message, true);
            }
        }

        async function printData(textData) {
            const encoder = new TextEncoder();
            const data = encoder.encode(textData);

            // ESC/POS commands
            const initPrinter = new Uint8Array([0x1B, 0x40]); // ESC @ - Initialize
            const cutPaper = new Uint8Array([0x1D, 0x56, 0x41, 0x00]); // GS V A - Cut

            await printerCharacteristic.writeValue(initPrinter);
            await new Promise(resolve => setTimeout(resolve, 100));

            // Send data in smaller chunks for stability
            const chunkSize = 200;
            for (let i = 0; i < data.length; i += chunkSize) {
                const chunk = data.slice(i, i + chunkSize);
                await printerCharacteristic.writeValue(chunk);
                await new Promise(resolve => setTimeout(resolve, 100));
            }

            await new Promise(resolve => setTimeout(resolve, 200));
            await printerCharacteristic.writeValue(cutPaper);
        }

        async function printTest() {
            if (!printerCharacteristic) {
                showStatus('ပရင်တာကို အရင်ချိတ်ဆက်ပါ', true);
                return;
            }

            try {
                showStatus('စမ်းသပ်စာမျက်နှာ ပုံနှိပ်နေပါသည်...');
                await printData(testData);
                showStatus('စမ်းသပ်စာမျက်နှာ ပုံနှိပ်ပြီးပါပြီ!');
            } catch (error) {
                showStatus('ပုံနှိပ်မှု မအောင်မြင်ပါ: ' + error.message, true);
            }
        }

        async function printReceipt() {
            if (!printerCharacteristic) {
                showStatus('ပရင်တာကို အရင်ချိတ်ဆက်ပါ', true);
                return;
            }

            try {
                showStatus('ဘောက်ချာ ပုံနှိပ်နေပါသည်...');
                await printData(receiptData);
                showStatus('ဘောက်ချာ ပုံနှိပ်ပြီးပါပြီ!');
            } catch (error) {
                showStatus('ပုံနှိပ်မှု မအောင်မြင်ပါ: ' + error.message, true);
            }
        }
    </script>

    @livewireScripts
</body>
</html>
