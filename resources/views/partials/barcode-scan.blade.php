{{--
    Barcode box: works with USB / Bluetooth scanners (they type the code and press Enter)
    and with the phone camera where the browser supports it (Chrome on Android).
    The Livewire component needs a `scanCode` property and a `scan()` method.
--}}
<div x-data="{
        open: false,
        supported: 'BarcodeDetector' in window,
        stream: null,
        timer: null,
        beep() {
            try {
                const a = new (window.AudioContext || window.webkitAudioContext)();
                const o = a.createOscillator(); const g = a.createGain();
                o.frequency.value = 1400; g.gain.value = 0.08;
                o.connect(g); g.connect(a.destination); o.start(); o.stop(a.currentTime + 0.08);
            } catch (e) {}
        },
        async start() {
            if (!this.supported) return;
            this.open = true;
            try {
                this.stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' } });
                this.$refs.video.srcObject = this.stream;
                await this.$refs.video.play();
                const detector = new BarcodeDetector({ formats: ['ean_13', 'ean_8', 'upc_a', 'upc_e', 'code_128', 'code_39', 'itf', 'qr_code'] });
                this.timer = setInterval(async () => {
                    try {
                        const codes = await detector.detect(this.$refs.video);
                        if (codes.length) {
                            const value = codes[0].rawValue;
                            this.stop();
                            $wire.scanCode = value;
                            $wire.scan();
                        }
                    } catch (e) {}
                }, 300);
            } catch (e) {
                this.stop();
                alert('Cannot open the camera. Allow camera access for this site, or use a barcode scanner.');
            }
        },
        stop() {
            clearInterval(this.timer); this.timer = null;
            if (this.stream) { this.stream.getTracks().forEach(t => t.stop()); this.stream = null; }
            this.open = false;
        }
    }"
    x-on:scanned.window="beep(); $nextTick(() => $refs.scan && $refs.scan.focus())"
    x-on:livewire:navigating.window="stop()"
    class="rounded-lg border border-indigo-200 bg-indigo-50 p-3 sm:p-4">
    <label for="scanCode" class="block text-sm font-medium text-indigo-900">{{ __('Scan barcode') }}</label>
    <div class="mt-2 flex gap-2">
        <div class="relative flex-1">
            <svg class="pointer-events-none absolute left-3 top-1/2 h-5 w-5 -translate-y-1/2 text-indigo-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path d="M3 5v14M7 5v14M11 5v14M14 5v14M18 5v14M21 5v14"/>
            </svg>
            <input x-ref="scan" id="scanCode" type="text" inputmode="text" autocomplete="off"
                   wire:model="scanCode" wire:keydown.enter.prevent="scan"
                   placeholder="{{ __('Scan, or type a barcode / item code and press Enter') }}"
                   class="cc-scan-input block w-full rounded-md border-0 py-2 pl-10 text-gray-900 shadow-sm ring-1 ring-inset ring-indigo-300 placeholder:text-gray-400 focus:ring-2 focus:ring-inset focus:ring-brand-500 sm:text-sm">
        </div>
        <button type="button" x-show="supported" @click="start()"
                class="inline-flex items-center gap-1 rounded-md bg-brand-500 px-3 py-2 text-sm font-semibold text-white shadow-sm hover:bg-brand-600">
            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/><circle cx="12" cy="13" r="4"/>
            </svg>
            <span class="hidden sm:inline">{{ __('Camera') }}</span>
        </button>
    </div>
    @error('scanCode') <span class="mt-1 block text-sm text-red-600">{{ $message }}</span> @enderror

    <div x-show="open" x-cloak class="fixed inset-0 z-50 flex flex-col items-center justify-center bg-black/80 p-4" @keydown.escape.window="stop()">
        <video x-ref="video" playsinline muted class="w-full max-w-md rounded-lg bg-black"></video>
        <p class="mt-3 text-sm text-white">{{ __('Point the camera at the barcode') }}</p>
        <button type="button" @click="stop()" class="mt-3 rounded-md bg-white px-4 py-2 text-sm font-semibold text-gray-900">{{ __('Close') }}</button>
    </div>
</div>
