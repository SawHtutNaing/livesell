<div>
    <div class="p-4 sm:p-6 lg:p-8">
        <div class="sm:flex sm:items-center">
            <div class="sm:flex-auto">
                <h1 class="text-base font-semibold leading-6 text-gray-900">{{ __('Settings') }}</h1>
                <p class="mt-2 text-sm text-gray-700">{{ __('Manage your shop settings here.') }}</p>
            </div>
            @can('settings.edit')
                <div class="mt-4 sm:mt-0 sm:ml-16">
                    <a href="{{ route('menu.edit') }}" wire:navigate class="inline-flex items-center gap-2 rounded-md bg-white px-3 py-2 text-sm font-semibold text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 hover:bg-gray-50">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="4" rx="1"></rect><rect x="3" y="10" width="18" height="4" rx="1"></rect><rect x="3" y="16" width="18" height="4" rx="1"></rect></svg>
                        {{ __('Sidebar Menu') }}
                    </a>
                </div>
            @endcan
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

        <div class="mt-8 bg-white p-6 rounded-lg shadow-md">
            <form wire:submit.prevent="save" class="mt-6 space-y-6">
                <div class="grid grid-cols-1 gap-x-6 gap-y-8 sm:grid-cols-6">
                    <div class="sm:col-span-3">
                        <label for="shop_name_title_one" class="block text-sm font-medium leading-6 text-gray-900">{{ __('Shop Name (Title One)') }}</label>
                        <input type="text" wire:model.live="shop_name_title_one" id="shop_name_title_one" class="mt-2 block w-full rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 focus:ring-2 focus:ring-inset focus:ring-indigo-600 sm:text-sm">
                        @error('shop_name_title_one') <span class="text-red-600 text-sm mt-1">{{ $message }}</span> @enderror
                    </div>

                    <div class="sm:col-span-3">
                        <label for="shop_name_title_two" class="block text-sm font-medium leading-6 text-gray-900">{{ __('Shop Name (Title Two - Description)') }}</label>
                        <input type="text" wire:model.live="shop_name_title_two" id="shop_name_title_two" class="mt-2 block w-full rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 focus:ring-2 focus:ring-inset focus:ring-indigo-600 sm:text-sm">
                        @error('shop_name_title_two') <span class="text-red-600 text-sm mt-1">{{ $message }}</span> @enderror
                    </div>

                    <div class="sm:col-span-3">
                        <label for="currency" class="block text-sm font-medium leading-6 text-gray-900">{{ __('Used Currency') }}</label>
                        <input type="text" wire:model.live="currency" id="currency" class="mt-2 block w-full rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 focus:ring-2 focus:ring-inset focus:ring-indigo-600 sm:text-sm">
                        @error('currency') <span class="text-red-600 text-sm mt-1">{{ $message }}</span> @enderror
                    </div>

                    <div class="sm:col-span-3">
                        <label for="phone_number" class="block text-sm font-medium leading-6 text-gray-900">{{ __('Phone Number') }}</label>
                        <input type="text" wire:model.live="phone_number" id="phone_number" class="mt-2 block w-full rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 focus:ring-2 focus:ring-inset focus:ring-indigo-600 sm:text-sm">
                        @error('phone_number') <span class="text-red-600 text-sm mt-1">{{ $message }}</span> @enderror
                    </div>

                    <div class="sm:col-span-3">
                        <label for="this_month_target" class="block text-sm font-medium leading-6 text-gray-900">{{ __('This Month Target') }}</label>
                        <input type="text" wire:model.live="this_month_target" id="this_month_target" class="mt-2 block w-full rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 focus:ring-2 focus:ring-inset focus:ring-indigo-600 sm:text-sm">
                        @error('this_month_target') <span class="text-red-600 text-sm mt-1">{{ $message }}</span> @enderror
                    </div>

                    <div class="sm:col-span-6">
                        <label for="thank_you_text" class="block text-sm font-medium leading-6 text-gray-900">{{ __('Thank You Text') }}</label>
                        <textarea wire:model.live="thank_you_text" id="thank_you_text" rows="3" class="mt-2 block w-full rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 focus:ring-2 focus:ring-inset focus:ring-indigo-600 sm:text-sm"></textarea>
                        @error('thank_you_text') <span class="text-red-600 text-sm mt-1">{{ $message }}</span> @enderror
                    </div>

                    <div class="sm:col-span-6">
                        <label for="logo" class="block text-sm font-medium leading-6 text-gray-900">{{ __('Shop Logo') }}</label>
                        <input type="file" wire:model="logo" id="logo" class="mt-2 block w-full text-sm text-gray-900 border border-gray-300 rounded-lg cursor-pointer bg-gray-50 focus:outline-none">
                        @error('logo') <span class="text-red-600 text-sm mt-1">{{ $message }}</span> @enderror

                        @if ($current_logo_path)
                            <p class="mt-2 text-sm text-gray-500">{{ __('Current Logo:') }}</p>
                            <img src="{{ \Storage::url($current_logo_path) }}" class="mt-2 h-20 w-20 object-contain">
                        @endif

                        @if ($logo)
                            <p class="mt-2 text-sm text-gray-500">{{ __('New Logo Preview:') }}</p>
                            <img src="{{ $logo->temporaryUrl() }}" class="mt-2 h-20 w-20 object-contain">
                        @endif
                    </div>
                </div>

                @php
                    $previewLogoUrl = $logo ? $logo->temporaryUrl() : ($current_logo_path ? \Storage::url($current_logo_path) : null);
                @endphp

                <div class="border-t border-gray-200 pt-6">
                    <h2 class="text-sm font-semibold text-gray-900">{{ __('Logo on printed receipt') }}</h2>
                    <p class="mt-1 text-sm text-gray-500">{{ __('Thermal printers only print black dots. Choose how the logo is turned into black and white, and check the preview — it is exactly what prints.') }}</p>

                    <div class="mt-4 grid grid-cols-1 gap-6 sm:grid-cols-2">
                        <div class="space-y-4">
                            <div>
                                <label for="logo_print_mode" class="block text-sm font-medium leading-6 text-gray-900">{{ __('Print style') }}</label>
                                <select wire:model.live="logo_print_mode" id="logo_print_mode" class="mt-2 block w-full rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 focus:ring-2 focus:ring-inset focus:ring-indigo-600 sm:text-sm">
                                    @foreach (\App\Models\Setting::LOGO_PRINT_MODES as $value => $label)
                                        <option value="{{ $value }}">{{ __($label) }}</option>
                                    @endforeach
                                </select>
                                @error('logo_print_mode') <span class="text-red-600 text-sm mt-1">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label for="logo_size" class="block text-sm font-medium leading-6 text-gray-900">{{ __('Logo size') }}</label>
                                <select wire:model.live="logo_size" id="logo_size" class="mt-2 block w-full rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 focus:ring-2 focus:ring-inset focus:ring-indigo-600 sm:text-sm">
                                    @foreach (\App\Models\Setting::LOGO_SIZES as $value => $label)
                                        <option value="{{ $value }}">{{ __($label) }}</option>
                                    @endforeach
                                </select>
                                @error('logo_size') <span class="text-red-600 text-sm mt-1">{{ $message }}</span> @enderror
                            </div>
                        </div>

                        <div>
                            <p class="text-sm font-medium text-gray-900">{{ __('Print preview') }}</p>
                            <div wire:key="logo-preview-{{ md5(($previewLogoUrl ?? '') . $logo_print_mode . $logo_size) }}"
                                 x-data="{
                                     async draw() {
                                         for (let i = 0; i < 40 && !window.ReceiptLogo; i++) await new Promise(r => setTimeout(r, 50));
                                         if (!window.ReceiptLogo) return;
                                         const canvas = this.$refs.canvas;
                                         const img = await window.ReceiptLogo.load(@js($previewLogoUrl));
                                         const ctx = canvas.getContext('2d');
                                         canvas.width = 576;
                                         if (!img) { canvas.height = 1; return; }
                                         canvas.height = 360;
                                         ctx.fillStyle = '#fff';
                                         ctx.fillRect(0, 0, canvas.width, canvas.height);
                                         const h = window.ReceiptLogo.draw(ctx, img, 288, 10, @js($logo_size), @js($logo_print_mode));
                                         const trimmed = ctx.getImageData(0, 0, 576, h + 20);
                                         canvas.height = h + 20;
                                         ctx.putImageData(trimmed, 0, 0);
                                     }
                                 }"
                                 x-init="draw()"
                                 class="mt-2 rounded-md border border-dashed border-gray-300 bg-white p-2">
                                @if ($previewLogoUrl)
                                    <canvas x-ref="canvas" class="w-full max-w-xs mx-auto block" style="image-rendering: pixelated;"></canvas>
                                @else
                                    <canvas x-ref="canvas" class="hidden"></canvas>
                                    <p class="text-sm text-gray-500 p-4 text-center">{{ __('Upload a logo to see how it prints.') }}</p>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>

                <div class="border-t border-gray-200 pt-6">
                    <h2 class="text-sm font-semibold text-gray-900">{{ __('Loyalty points') }}</h2>
                    <p class="mt-1 text-sm text-gray-500">{{ __('When creating an invoice, suggest 1 point for every this many Ks of the total. Staff can still change the number. Leave empty to type points by hand.') }}</p>
                    <div class="mt-3 flex items-center gap-2 text-sm text-gray-700">
                        <span>{{ __('1 point for every') }}</span>
                        <input type="number" min="1" step="1" wire:model="points_per_amount" placeholder="{{ __('e.g. 1000') }}" class="w-32 rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 focus:ring-2 focus:ring-inset focus:ring-indigo-600 sm:text-sm">
                        <span>{{ __('Ks') }}</span>
                    </div>
                    @error('points_per_amount') <span class="text-red-600 text-sm mt-1 block">{{ $message }}</span> @enderror
                </div>

                <div class="border-t border-gray-200 pt-6">
                    <h2 class="text-sm font-semibold text-gray-900">{{ __('Sizes and colours') }}</h2>
                    <p class="mt-1 text-sm text-gray-500">{{ __('Turn on what your shop sells by. Each item can then have its own sizes and/or colours, each with its own stock, barcode, cost and price. Items without them work as before.') }}</p>
                    <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div class="rounded-md p-3 ring-1 ring-gray-200">
                            <label class="flex items-center gap-2 text-sm font-semibold text-gray-800">
                                <input type="checkbox" wire:model.live="variant_size" class="h-4 w-4 rounded border-gray-300 text-indigo-600 focus:ring-indigo-600">
                                {{ __('Sizes') }}
                            </label>
                            <textarea wire:model="variant_sizes_text" rows="2" @disabled(! $variant_size) placeholder="S, M, L, XL" class="mt-2 block w-full rounded-md border-0 py-1.5 text-sm text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 disabled:bg-gray-50 disabled:text-gray-400"></textarea>
                            @error('variant_sizes_text') <span class="text-red-600 text-xs block">{{ $message }}</span> @enderror
                        </div>
                        <div class="rounded-md p-3 ring-1 ring-gray-200">
                            <label class="flex items-center gap-2 text-sm font-semibold text-gray-800">
                                <input type="checkbox" wire:model.live="variant_color" class="h-4 w-4 rounded border-gray-300 text-indigo-600 focus:ring-indigo-600">
                                {{ __('Colours') }}
                            </label>
                            <textarea wire:model="variant_colors_text" rows="2" @disabled(! $variant_color) placeholder="{{ __('Black, White, Red') }}" class="mt-2 block w-full rounded-md border-0 py-1.5 text-sm text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 disabled:bg-gray-50 disabled:text-gray-400"></textarea>
                            @error('variant_colors_text') <span class="text-red-600 text-xs block">{{ $message }}</span> @enderror
                        </div>
                    </div>
                    <p class="mt-2 text-xs text-gray-500">{{ __('Separate with commas. These are ready-made choices; any other size or colour can still be typed on an item. Turning an option off hides it on new entries; sizes and colours already saved keep showing.') }}</p>
                </div>

                <div class="border-t border-gray-200 pt-6">
                    <h2 class="text-sm font-semibold text-gray-900">{{ __('Show on receipt') }}</h2>
                    <p class="mt-1 text-sm text-gray-500">{{ __('Tick the lines to print on the receipt (preview and Bluetooth print). Items and the total always print.') }}</p>
                    <div class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach (\App\Models\Setting::RECEIPT_FIELDS as $key => [$label])
                            <label class="flex items-center gap-2 text-sm text-gray-700">
                                <input type="checkbox" wire:model="receipt_fields.{{ $key }}" class="h-4 w-4 rounded border-gray-300 text-indigo-600 focus:ring-indigo-600">
                                {{ __($label) }}
                            </label>
                        @endforeach
                    </div>
                </div>

                @can('settings.edit')
                <div class="flex items-center justify-end gap-x-6">
                    <button type="submit" class="rounded-md bg-indigo-600 px-3 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600">
                        {{ __('Save Settings') }}
                    </button>
                </div>
                @endcan
            </form>
        </div>
    </div>
</div>

@push('scripts')
@include('partials.receipt-logo-script')
@endpush
