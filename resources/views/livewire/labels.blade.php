<div>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Barcode Stickers') }}
        </h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 grid grid-cols-1 lg:grid-cols-3 gap-6">

            {{-- ============ Sticker settings ============ --}}
            <div class="space-y-6">
                <div class="bg-white shadow-sm sm:rounded-lg p-5 space-y-4">
                    <h3 class="font-semibold text-gray-900">{{ __('Sticker size') }}</h3>
                    <div class="space-y-2">
                        @foreach ($formats as $key => [$label])
                            <label class="flex items-start gap-2 rounded-md p-2 ring-1 ring-inset {{ $format === $key ? 'ring-indigo-500 bg-indigo-50' : 'ring-gray-200' }} cursor-pointer">
                                <input type="radio" wire:model.live="format" value="{{ $key }}" class="mt-0.5 text-indigo-600 focus:ring-indigo-500">
                                <span class="text-sm text-gray-800">{{ __($label) }}</span>
                            </label>
                        @endforeach
                    </div>

                    @if (str_starts_with($format, 'a4'))
                        <div class="grid grid-cols-3 gap-3 border-t pt-4">
                            <div>
                                <label class="block text-xs font-medium text-gray-700">{{ __('Skip first') }}</label>
                                <input type="number" min="0" wire:model.live.debounce.400ms="skip" class="mt-1 block w-full rounded-md border-0 py-1.5 text-sm shadow-sm ring-1 ring-inset ring-gray-300">
                                <p class="mt-1 text-[11px] text-gray-500">{{ __('already used') }}</p>
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-gray-700">{{ __('Move down') }}</label>
                                <input type="number" step="0.5" min="-10" max="10" wire:model.live.debounce.400ms="offset_top" class="mt-1 block w-full rounded-md border-0 py-1.5 text-sm shadow-sm ring-1 ring-inset ring-gray-300">
                                <p class="mt-1 text-[11px] text-gray-500">{{ __('mm') }}</p>
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-gray-700">{{ __('Move right') }}</label>
                                <input type="number" step="0.5" min="-10" max="10" wire:model.live.debounce.400ms="offset_left" class="mt-1 block w-full rounded-md border-0 py-1.5 text-sm shadow-sm ring-1 ring-inset ring-gray-300">
                                <p class="mt-1 text-[11px] text-gray-500">{{ __('mm') }}</p>
                            </div>
                        </div>
                        <p class="text-xs text-gray-500">{{ __('If the print lands off the stickers, move it a little and print again.') }}</p>
                    @else
                        <p class="text-xs text-gray-500 border-t pt-3">{{ __('In the printer settings choose paper size :w × :h mm, margins: none, scale 100%.', ['w' => $sheet['width'], 'h' => $sheet['height']]) }}</p>
                    @endif
                </div>

                <div class="bg-white shadow-sm sm:rounded-lg p-5">
                    <h3 class="font-semibold text-gray-900">{{ __('On the sticker') }}</h3>
                    <div class="mt-3 space-y-2">
                        @foreach ($fieldLabels as $key => [$label])
                            <label class="flex items-center gap-2 text-sm text-gray-800">
                                <input type="checkbox" wire:model.live="fields.{{ $key }}" class="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500">
                                {{ __($label) }}
                            </label>
                        @endforeach
                    </div>
                    <p class="mt-3 text-xs text-gray-500">{{ __('The barcode is always printed. These choices are saved for next time.') }}</p>
                </div>
            </div>

            {{-- ============ Items ============ --}}
            <div class="lg:col-span-2 space-y-6">
                <div class="bg-white shadow-sm sm:rounded-lg p-5 space-y-4">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">{{ __('Scan') }}</label>
                            @include('partials.barcode-scan')
                            @error('scanCode') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                        </div>
                        <div class="relative">
                            <label for="labelSearch" class="block text-sm font-medium text-gray-700 mb-1">{{ __('Or search') }}</label>
                            <input id="labelSearch" type="text" wire:model.live.debounce.300ms="search" placeholder="{{ __('Name, code or category') }}" autocomplete="off"
                                   class="block w-full rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 focus:ring-2 focus:ring-inset focus:ring-indigo-600 sm:text-sm">
                            @if ($results)
                                <ul class="absolute z-20 mt-1 w-full rounded-md bg-white shadow-lg ring-1 ring-black/5 max-h-72 overflow-y-auto">
                                    @foreach ($results as $r)
                                        <li>
                                            <button type="button" wire:click="pick({{ $r['id'] }})" class="flex w-full items-center justify-between px-3 py-2 text-left text-sm hover:bg-indigo-50">
                                                <span><span class="font-medium text-gray-900">{{ $r['name'] }}</span> <span class="text-gray-500">{{ $r['code'] }}</span></span>
                                                <span class="text-xs {{ $r['barcode'] ? 'text-gray-500' : 'text-amber-700' }}">{{ $r['barcode'] ?: 'no barcode' }}</span>
                                            </button>
                                        </li>
                                    @endforeach
                                </ul>
                            @endif
                        </div>
                    </div>

                    @if ($missing > 0)
                        <div class="flex flex-wrap items-center justify-between gap-2 rounded-md bg-amber-50 px-3 py-2 ring-1 ring-amber-200">
                            <p class="text-sm text-amber-900">{{ __(':n item(s) have no barcode yet, so no sticker is printed for them.', ['n' => $missing]) }}</p>
                            @can('items.edit')
                                <button type="button" wire:click="generateMissing" class="rounded-md bg-amber-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-amber-500">{{ __('Make barcodes') }}</button>
                            @endcan
                        </div>
                    @endif

                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200 text-sm">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-3 py-2 text-left font-semibold text-gray-900">{{ __('Item') }}</th>
                                    <th class="px-3 py-2 text-left font-semibold text-gray-900">{{ __('Barcode') }}</th>
                                    <th class="px-3 py-2 text-right font-semibold text-gray-900">{{ __('Price on sticker') }}</th>
                                    <th class="px-3 py-2 text-right font-semibold text-gray-900">{{ __('Stickers') }}</th>
                                    <th class="px-3 py-2"></th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                @forelse ($lines as $i => $line)
                                    <tr wire:key="label-line-{{ $line['item_id'] }}-{{ $line['item_variant_id'] ?? 0 }}">
                                        <td class="px-3 py-2 text-gray-900">{{ $line['name'] }}@if (! empty($line['variant'])) <span class="ml-1 rounded bg-indigo-50 px-1.5 py-0.5 text-xs font-semibold text-indigo-700">{{ $line['variant'] }}</span>@endif <span class="block text-xs text-gray-500">{{ $line['code'] }}</span></td>
                                        <td class="px-3 py-2 font-mono text-xs {{ $line['barcode'] ? 'text-gray-700' : 'text-amber-700' }}">{{ $line['barcode'] ?: 'none' }}</td>
                                        <td class="px-3 py-2 text-right">
                                            <input type="number" min="0" step="1" wire:model.blur="lines.{{ $i }}.price" class="w-28 rounded-md border-0 py-1 text-right text-sm shadow-sm ring-1 ring-inset ring-gray-300">
                                        </td>
                                        <td class="px-3 py-2 text-right">
                                            <input type="number" min="0" max="1000" step="1" wire:model.blur="lines.{{ $i }}.qty" class="w-20 rounded-md border-0 py-1 text-right text-sm shadow-sm ring-1 ring-inset ring-gray-300">
                                        </td>
                                        <td class="px-3 py-2 text-right"><button type="button" wire:click="removeLine({{ $i }})" class="text-xs text-red-600 hover:text-red-800">{{ __('Remove') }}</button></td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5" class="px-3 py-8 text-center text-gray-500">{{ __('Scan or search items to add them. You can also open this page from a purchase (one sticker per piece bought).') }}</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    @if ($lines)
                        <div class="flex flex-wrap items-center gap-2">
                            <button type="button" wire:click="qtyFromStock" class="rounded-md bg-white px-3 py-1.5 text-xs font-semibold text-gray-700 ring-1 ring-inset ring-gray-300 hover:bg-gray-50">{{ __('One per piece in stock') }}</button>
                            <button type="button" wire:click="clear" class="rounded-md bg-white px-3 py-1.5 text-xs font-semibold text-gray-700 ring-1 ring-inset ring-gray-300 hover:bg-gray-50">{{ __('Clear list') }}</button>
                        </div>
                    @endif
                </div>

                {{-- ============ Preview + print ============ --}}
                <div class="bg-white shadow-sm sm:rounded-lg p-5"
                     wire:key="label-sheet-{{ md5(json_encode($sheet)) }}"
                     x-data="{ sheet: @js($sheet), busy: false }"
                     x-init="$nextTick(() => window.ShopLabels.preview($refs.preview, sheet))">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h3 class="font-semibold text-gray-900">{{ __('Preview') }}</h3>
                            <p class="text-sm text-gray-500">
                                {{ __(':n sticker(s)', ['n' => number_format($total)]) }}
                                <span x-show="sheet.cols" x-text="'· ' + window.ShopLabels.pageCount(sheet) + ' A4 page(s)'"></span>
                            </p>
                        </div>
                        <button type="button" :disabled="busy || {{ $total }} === 0"
                                x-on:click="busy = true; window.ShopLabels.print(sheet).finally(() => busy = false)"
                                class="inline-flex items-center gap-2 rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500 disabled:opacity-50">
                            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M5 2.75C5 1.784 5.784 1 6.75 1h6.5c.966 0 1.75.784 1.75 1.75v3.552c.377.046.752.097 1.126.153A2.212 2.212 0 0118 8.653v4.097A2.25 2.25 0 0115.75 15h-.241l.305 1.984A1.75 1.75 0 0114.084 19H5.915a1.75 1.75 0 01-1.73-2.016L4.492 15H4.25A2.25 2.25 0 012 12.75V8.653c0-1.082.775-2.034 1.874-2.198.374-.056.75-.107 1.127-.153L5 6.25v-3.5zm8.5 3.397a41.533 41.533 0 00-7 0V2.75a.25.25 0 01.25-.25h6.5a.25.25 0 01.25.25v3.397zM6.608 12.5a.25.25 0 00-.247.212l-.693 4.5a.25.25 0 00.247.288h8.17a.25.25 0 00.246-.288l-.692-4.5a.25.25 0 00-.247-.212H6.608z" clip-rule="evenodd" /></svg>
                            <span x-text="busy ? {{ \Illuminate\Support\Js::from(__('Preparing…')) }} : {{ \Illuminate\Support\Js::from(__('Print stickers')) }}"></span>
                        </button>
                    </div>
                    <div x-ref="preview" wire:ignore class="mt-4 min-h-[60px] overflow-x-auto rounded-md bg-gray-100 p-4"></div>
                    <p class="mt-2 text-xs text-gray-500">{{ __('Preview is shown at 2× size, one per item.') }}</p>
                </div>
            </div>
        </div>
    </div>

    @include('partials.labels-script')
</div>
