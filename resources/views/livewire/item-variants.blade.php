<div>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Sizes / Colours') }}</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <a href="{{ route('items') }}" wire:navigate class="text-sm text-gray-500 hover:text-gray-800">&larr; {{ __('Back to Items') }}</a>
                    <h3 class="mt-1 text-lg font-semibold text-gray-900">{{ $item->name }} <span class="text-sm text-gray-500">{{ $item->code }}</span></h3>
                </div>
                <div class="rounded-lg bg-indigo-50 px-4 py-2 text-right ring-1 ring-indigo-100">
                    <p class="text-xs text-indigo-700">{{ __('Total stock') }}</p>
                    <p class="text-2xl font-bold tabular-nums text-indigo-800">{{ number_format($item->has_variants ? $total : $item->left_stock) }}</p>
                </div>
            </div>

            @if (! $options['size'] && ! $options['color'] && ! $rows)
                <div class="rounded-lg bg-amber-50 p-4 text-sm text-amber-900 ring-1 ring-amber-200">
                    {{ __('Sizes and colours are switched off for this shop.') }}
                    @can('settings.edit')
                        <a href="{{ route('settings') }}" wire:navigate class="font-semibold underline">{{ __('Turn them on in Settings') }}</a>
                    @endcan
                </div>
            @endif

            {{-- ============ Add sizes / colours ============ --}}
            @if ($options['size'] || $options['color'])
                <div class="bg-white shadow-sm sm:rounded-lg p-5">
                    <h3 class="font-semibold text-gray-900">{{ __('Add sizes / colours') }}</h3>
                    <p class="mt-1 text-sm text-gray-500">{{ __('Pick them, then press Add. Every picked size is made with every picked colour.') }}</p>

                    <div class="mt-4 grid grid-cols-1 gap-5 {{ $options['size'] && $options['color'] ? 'md:grid-cols-2' : '' }}">
                        @foreach (['size' => [__('Sizes'), $options['sizes'], $pickSizes, 'customSize'], 'color' => [__('Colours'), $options['colors'], $pickColors, 'customColor']] as $type => [$title, $list, $picked, $customProp])
                            @if ($options[$type])
                                <div>
                                    <p class="text-sm font-semibold text-gray-800">{{ $title }}</p>
                                    <div class="mt-2 flex flex-wrap gap-2">
                                        @foreach (array_unique([...$list, ...$picked]) as $value)
                                            <button type="button" wire:click="togglePick('{{ $type }}', @js($value))"
                                                    class="rounded-full px-3 py-1 text-sm ring-1 ring-inset {{ in_array($value, $picked, true) ? 'bg-indigo-600 text-white ring-indigo-600' : 'bg-white text-gray-700 ring-gray-300 hover:bg-gray-50' }}">
                                                {{ $value }}
                                            </button>
                                        @endforeach
                                    </div>
                                    <div class="mt-2 flex gap-2">
                                        <input type="text" wire:model="{{ $customProp }}" wire:keydown.enter.prevent="addCustom('{{ $type }}')" maxlength="50"
                                               placeholder="{{ $type === 'size' ? __('Other size…') : __('Other colour…') }}"
                                               class="w-48 rounded-md border-0 py-1.5 text-sm text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300">
                                        <button type="button" wire:click="addCustom('{{ $type }}')" class="rounded-md bg-white px-3 py-1.5 text-sm font-semibold text-gray-700 ring-1 ring-inset ring-gray-300 hover:bg-gray-50">+</button>
                                    </div>
                                </div>
                            @endif
                        @endforeach
                    </div>
                    @error('pick') <span class="mt-2 block text-sm text-red-600">{{ $message }}</span> @enderror

                    @php $n = max(1, count($options['size'] ? $pickSizes : [])) * max(1, count($options['color'] ? $pickColors : [])); @endphp
                    <div class="mt-4 flex justify-end">
                        <button type="button" wire:click="addCombinations" @disabled(! $pickSizes && ! $pickColors)
                                class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500 disabled:opacity-50">
                            {{ __('Add :n', ['n' => ($pickSizes || $pickColors) ? $n : 0]) }}
                        </button>
                    </div>
                </div>
            @endif

            {{-- ============ The item's sizes / colours ============ --}}
            @if ($rows)
                <div class="bg-white shadow-sm sm:rounded-lg p-5">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h3 class="font-semibold text-gray-900">{{ __('Stock, barcode and price for each') }}</h3>
                        <button type="button" wire:click="generateBarcodes" class="rounded-md bg-white px-3 py-1.5 text-xs font-semibold text-gray-700 ring-1 ring-inset ring-gray-300 hover:bg-gray-50">{{ __('Make missing barcodes') }}</button>
                    </div>
                    <p class="mt-1 text-xs text-gray-500">{{ __('Empty cost or price = the item\'s own. Changing stock here is saved in the item\'s log as stock in / out.') }}</p>

                    <div class="mt-3 overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200 text-sm">
                            <thead class="bg-gray-50">
                                <tr>
                                    @if ($showSize)<th class="px-2 py-2 text-left font-semibold text-gray-900">{{ __('Size') }}</th>@endif
                                    @if ($showColor)<th class="px-2 py-2 text-left font-semibold text-gray-900">{{ __('Colour') }}</th>@endif
                                    <th class="px-2 py-2 text-left font-semibold text-gray-900">{{ __('Barcode') }}</th>
                                    <th class="px-2 py-2 text-right font-semibold text-gray-900">{{ __('Cost price') }}</th>
                                    @foreach ($units as $u)
                                        <th class="px-2 py-2 text-right font-semibold text-gray-900">{{ __('Price') }} <span class="font-normal text-gray-500">/ {{ $u->unit->name ?? '' }}</span></th>
                                    @endforeach
                                    <th class="px-2 py-2 text-right font-semibold text-gray-900">{{ __('Stock') }}</th>
                                    <th class="px-2 py-2 text-right font-semibold text-gray-900">{{ __('Alert at') }}</th>
                                    <th class="px-2 py-2 text-center font-semibold text-gray-900">{{ __('On sale') }}</th>
                                    <th class="px-2 py-2"></th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                @foreach ($rows as $id => $row)
                                    <tr wire:key="variant-{{ $id }}" class="{{ $row['active'] ? '' : 'bg-gray-50 text-gray-400' }}">
                                        @if ($row['is_default'])
                                            <td colspan="{{ ($showSize ? 1 : 0) + ($showColor ? 1 : 0) }}" class="px-2 py-2 text-gray-500 italic">{{ __('No size (stock from before)') }}</td>
                                        @else
                                            @if ($showSize)<td class="px-2 py-2 font-semibold text-gray-900">{{ $row['size'] ?? '—' }}</td>@endif
                                            @if ($showColor)<td class="px-2 py-2 text-gray-900">{{ $row['color'] ?? '—' }}</td>@endif
                                        @endif
                                        <td class="px-2 py-2">
                                            <input type="text" wire:model="rows.{{ $id }}.barcode" x-on:keydown.enter.prevent class="w-36 rounded-md border-0 py-1 font-mono text-xs shadow-sm ring-1 ring-inset ring-gray-300">
                                            @error("rows.$id.barcode") <span class="block text-xs text-red-600">{{ $message }}</span> @enderror
                                        </td>
                                        <td class="px-2 py-2 text-right">
                                            <input type="number" min="0" step="1" wire:model="rows.{{ $id }}.cost_price" placeholder="{{ number_format($item->each_price) }}" class="w-24 rounded-md border-0 py-1 text-right text-sm shadow-sm ring-1 ring-inset ring-gray-300">
                                        </td>
                                        @foreach ($units as $u)
                                            <td class="px-2 py-2 text-right">
                                                <input type="number" min="0" step="1" wire:model="rows.{{ $id }}.prices.{{ $u->unit_id }}" placeholder="{{ number_format($u->price) }}" class="w-24 rounded-md border-0 py-1 text-right text-sm shadow-sm ring-1 ring-inset ring-gray-300">
                                            </td>
                                        @endforeach
                                        <td class="px-2 py-2 text-right">
                                            <input type="number" min="0" step="1" wire:model="rows.{{ $id }}.stock" class="w-20 rounded-md border-0 py-1 text-right text-sm font-semibold shadow-sm ring-1 ring-inset {{ (int) $row['stock'] !== (int) $row['stock_saved'] ? 'ring-amber-400 bg-amber-50' : 'ring-gray-300' }}">
                                            @error("rows.$id.stock") <span class="block text-xs text-red-600">{{ $message }}</span> @enderror
                                        </td>
                                        <td class="px-2 py-2 text-right">
                                            <input type="number" min="0" step="1" wire:model="rows.{{ $id }}.low_stock_alert" class="w-16 rounded-md border-0 py-1 text-right text-sm shadow-sm ring-1 ring-inset ring-gray-300">
                                        </td>
                                        <td class="px-2 py-2 text-center">
                                            <input type="checkbox" wire:model="rows.{{ $id }}.active" class="h-4 w-4 rounded border-gray-300 text-indigo-600">
                                        </td>
                                        <td class="px-2 py-2 text-right">
                                            <button type="button" wire:click="remove({{ $id }})" class="text-xs text-red-600 hover:text-red-800">{{ __('Remove') }}</button>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-4 flex justify-end">
                        <button type="button" wire:click="save" class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500">{{ __('Save') }}</button>
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>
