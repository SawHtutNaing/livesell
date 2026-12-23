<div x-data="barcodeCamera(@js([
        'unavailable' => __('Camera access is unavailable. Open this site using HTTPS, or enter the barcode below.'),
        'denied' => __('Allow camera access in your browser settings, then try again.'),
        'notFound' => __('No camera was found. Connect a camera or enter the barcode below.'),
        'busy' => __('The camera is in use. Close other camera apps, then try again.'),
        'failed' => __('Could not start scanning. Try again, or enter the barcode below.'),
    ]))"
    x-on:scanned.window="beep()"
    class="rounded-lg border border-indigo-200 bg-indigo-50 p-3 sm:p-4">
    <label for="scanCode" class="flex items-center gap-2 text-sm font-medium text-indigo-900">
        <svg class="h-5 w-5 text-indigo-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
            <path d="M3 5v14M7 5v14M11 5v14M14 5v14M18 5v14M21 5v14"/>
        </svg>
        {{ __('Scan barcode') }}
    </label>
    <div class="mt-2 flex flex-col gap-2 sm:flex-row">
        <div class="min-w-0 sm:flex-1">
            <input id="scanCode" type="text" inputmode="text" enterkeyhint="go" autocomplete="off" autocapitalize="off" spellcheck="false"
                   wire:model="scanCode" wire:keydown.enter.prevent="scan"
                   placeholder="{{ __('Barcode or item code') }}" title="{{ __('Scan, or type a barcode / item code and press Enter') }}"
                   class="block w-full rounded-md border-0 py-2 !text-base text-gray-900 shadow-sm ring-1 ring-inset ring-indigo-300 placeholder:text-gray-400 focus:ring-2 focus:ring-inset focus:ring-indigo-600">
        </div>
        <button type="button" @click="start()" :disabled="open" aria-haspopup="dialog"
                class="inline-flex min-h-11 shrink-0 items-center justify-center gap-2 rounded-md bg-indigo-600 px-3 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500 disabled:opacity-60">
            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/><circle cx="12" cy="13" r="4"/>
            </svg>
            <span>{{ __('Camera') }}</span>
        </button>
    </div>
    @error('scanCode') <span class="mt-1 block text-sm text-red-600">{{ $message }}</span> @enderror
    <p x-show="error && !open" x-cloak x-text="error" role="alert" class="mt-2 text-sm text-red-700"></p>
    <template x-teleport="body">
        <div x-show="open" x-cloak @click.self="stop()" @keydown.escape.window="if (open) stop()"
             @keydown.tab.prevent="(error && document.activeElement === $refs.close ? $refs.retry : $refs.close).focus()"
             role="dialog" aria-modal="true" aria-label="{{ __('Scan barcode') }}"
             class="fixed inset-0 z-[100] flex items-center justify-center overflow-hidden bg-black/80 p-2 sm:p-4"
             style="padding:max(.5rem,env(safe-area-inset-top)) max(.5rem,env(safe-area-inset-right)) max(.5rem,env(safe-area-inset-bottom)) max(.5rem,env(safe-area-inset-left));">
            <section class="flex w-full max-w-2xl flex-col overflow-hidden rounded-xl bg-white shadow-xl" style="max-height:100%;max-height:min(100%,100dvh - 2rem);">
                <header class="flex shrink-0 items-center justify-between gap-3 border-b p-3 sm:px-5">
                    <h2 class="font-semibold text-gray-900">{{ __('Scan barcode') }}</h2>
                    <button type="button" x-ref="close" @click="stop()" class="rounded-md px-3 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-100">{{ __('Close') }}</button>
                </header>
                <div class="min-h-0 overflow-y-auto overscroll-contain">
                    <div x-show="!error" class="relative overflow-hidden bg-black">
                        <video wire:ignore x-ref="video" autoplay playsinline muted class="block w-full object-contain" style="height:55vh;height:min(55dvh,28rem);"></video>
                        <div x-show="loading" class="absolute inset-0 flex items-center justify-center bg-black/60 p-4 text-center text-sm text-white" role="status">{{ __('Starting camera...') }}</div>
                    </div>
                    <footer class="space-y-3 p-3 sm:p-5">
                        <p x-show="!error" class="text-sm text-gray-700">{{ __('Point the camera at the barcode') }}</p>
                        <p x-show="error" x-text="error" role="alert" class="text-sm text-red-700"></p>
                        <button type="button" x-ref="retry" x-show="error" @click="retry()" class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white">{{ __('Try camera again') }}</button>
                    </footer>
                </div>
            </section>
        </div>
    </template>
</div>
