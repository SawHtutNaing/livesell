<div class="purchase-create sm:p-4 lg:p-6">
    <div class="sm:flex sm:items-center sm:justify-between">
        <div>
            <h1 class="text-base font-semibold leading-6 text-gray-900">{{ __('New purchase') }}</h1>
            <p class="mt-1 text-sm text-gray-600">{{ __('Stock goes up when you save. What you don\'t pay now is owed to the supplier.') }}</p>
        </div>
        <a href="{{ route('purchases.index') }}" wire:navigate class="mt-3 sm:mt-0 inline-block text-sm text-gray-600 hover:text-gray-900">{{ __('← Purchases') }}</a>
    </div>

    <form wire:submit.prevent="save" class="mt-6 space-y-6">
        <div class="grid grid-cols-1 gap-4 rounded-lg bg-white p-4 shadow-sm ring-1 ring-gray-200 sm:grid-cols-2 xl:grid-cols-3">
            <div>
                <label for="purchase-supplier" class="block text-sm font-medium text-gray-900">{{ __('Supplier') }}</label>
                <select id="purchase-supplier" wire:model="supplier_id" @disabled($unknown_supplier) class="mt-1 block w-full rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 sm:text-sm">
                    <option value="">{{ $unknown_supplier ? __('Unknown supplier') : __('Choose…') }}</option>
                    @foreach ($suppliers as $s)
                        <option value="{{ $s->id }}">{{ $s->name }}</option>
                    @endforeach
                </select>
                <label class="mt-2 flex cursor-pointer items-center gap-2 text-sm text-gray-700">
                    <input type="checkbox" wire:model.live="unknown_supplier" class="h-4 w-4 rounded border-gray-300 text-indigo-600 focus:ring-indigo-600">
                    {{ __('Unknown supplier') }}
                </label>
                @error('supplier_id') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                @can('suppliers.create')
                    <a href="{{ route('suppliers.index') }}" wire:navigate class="mt-1 inline-block text-xs text-indigo-600">{{ __('+ Add supplier') }}</a>
                @endcan
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-900">{{ __('Purchase date') }}</label>
                <input type="date" wire:model="purchase_date" class="mt-1 block w-full rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 sm:text-sm">
                @error('purchase_date') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
            </div>
            <div>
                <label for="purchase-baht-rate" class="block text-sm font-medium text-gray-900">{{ __('Baht exchange rate') }}</label>
                <div class="mt-1 flex items-center gap-2">
                    <span class="shrink-0 text-sm text-gray-600">1 THB =</span>
                    <input id="purchase-baht-rate" type="number" min="0.000001" step="0.000001" inputmode="decimal" wire:model="baht_exchange_rate" placeholder="{{ __('Optional') }}" class="block w-full rounded-md border-gray-300 py-1.5 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                    <span class="text-sm text-gray-600">MMK</span>
                </div>
                @error('baht_exchange_rate') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-900">{{ __('Note') }}</label>
                <input type="text" wire:model="note" placeholder="{{ __('e.g. supplier\'s voucher no.') }}" class="mt-1 block w-full rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 sm:text-sm">
@error('note') <span class="block text-xs text-red-600 mt-1">{{ $message }}</span> @enderror
            </div>
        </div>

        <div class="rounded-lg bg-white p-4 shadow-sm ring-1 ring-gray-200 space-y-4">
            <h2 class="text-sm font-semibold text-gray-900">{{ __('Items') }}</h2>
            @include('partials.barcode-scan')

            <div class="relative">
                <input type="text" wire:model.live.debounce.300ms="search" placeholder="{{ __('Name, code or category') }}" class="block w-full rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 sm:text-sm">
                @if ($searchResults)
                    <ul class="absolute z-40 mt-1 w-full rounded-md border border-gray-200 bg-white shadow-lg max-h-60 overflow-y-auto">
                        @foreach ($searchResults as $r)
                            <li wire:click="addItem({{ $r['id'] }})" class="cursor-pointer px-4 py-2 text-sm text-gray-700 hover:bg-indigo-600 hover:text-white">{{ $r['name'] }} ({{ $r['code'] }})</li>
                        @endforeach
                    </ul>
                @endif
            </div>
            @error('lines') <span class="text-sm text-red-600">{{ $message }}</span> @enderror

            @can('items.edit')
                <p class="text-xs leading-5 text-gray-600">{{ __('Enter a new sell price to update retail when you save. Leave it blank to keep the current price.') }}</p>
            @endcan
            <div class="purchase-lines">
                <table class="w-full text-sm">
                    <thead class="text-left text-xs uppercase text-gray-500">
                        <tr><th class="py-2 pr-3">{{ __('Item') }}</th><th class="py-2 pr-3">{{ __('In stock') }}</th><th class="py-2 pr-3">{{ __('Qty') }}</th><th class="py-2 pr-3">{{ __('Cost each') }}</th>@can('items.edit')<th class="py-2 pr-3">{{ __('Sell price') }}</th>@endcan<th class="py-2 pr-3 text-right">{{ __('Total') }}</th><th></th></tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($lines as $i => $line)
                            <tr wire:key="pl-{{ $line['item_id'] }}-{{ $i }}">
                                <td class="purchase-item py-2 pr-3"><span class="font-medium text-gray-900">{{ $line['name'] }}</span> <span class="text-xs text-gray-500">{{ $line['code'] }}</span>
                                    @if (! $unknown_supplier && ! empty($line['item_supplier']))
                                        <span class="block text-xs text-gray-500">{{ __('Item supplier') }} · {{ $line['item_supplier'] }}</span>
                                    @endif
                                    @if (! empty($line['variants']))
                                        <select wire:change="setLineVariant({{ $i }}, $event.target.value)" class="mt-1 block w-40 rounded-md border-0 py-1 text-sm ring-1 ring-inset {{ ($line['item_variant_id'] ?? null) ? 'ring-gray-300' : 'ring-amber-400' }}">
                                            <option value="">{{ __('Size / Colour') }}…</option>
                                            @foreach ($line['variants'] as $v)
                                                <option value="{{ $v['id'] }}" @selected((int) ($line['item_variant_id'] ?? 0) === $v['id'])>{{ $v['label'] }}</option>
                                            @endforeach
                                        </select>
                                        @error("lines.$i.item_variant_id") <span class="block text-xs text-red-600">{{ $message }}</span> @enderror
                                    @endif
                                </td>
                                <td class="purchase-stock py-2 pr-3 text-gray-600"><span class="purchase-label">{{ __('In stock') }}</span>{{ $line['stock'] }}</td>
                                <td class="purchase-quantity py-2 pr-3"><label><span class="purchase-label">{{ __('Qty') }}</span><input type="number" inputmode="numeric" aria-label="{{ __('Qty') }}" min="1" wire:model.blur="lines.{{ $i }}.quantity" class="w-20 rounded-md border-0 py-1 text-gray-900 ring-1 ring-inset ring-gray-300 sm:text-sm"></label></td>
                                <td class="py-2 pr-3"><label><span class="purchase-label">{{ __('Cost each') }}</span><input type="number" inputmode="decimal" aria-label="{{ __('Cost each') }}" min="0" step="0.01" wire:model.blur="lines.{{ $i }}.unit_cost" class="w-28 rounded-md border-0 py-1 text-gray-900 ring-1 ring-inset ring-gray-300 sm:text-sm"></label></td>
                                @can('items.edit')
                                    <td class="py-2 pr-3">
                                        <label>
                                            <span class="purchase-label">{{ __('Sell price') }}</span>
                                            <input type="number" inputmode="decimal" min="0" max="99999999.99" step="0.01"
                                                wire:model="lines.{{ $i }}.sell_price" aria-label="{{ __('Sell price') }}"
                                                placeholder="{{ $line['current_price'] ?? '—' }}" class="w-32 rounded-md border-gray-300 py-1 sm:text-sm">
                                        </label>
                                        @error("lines.$i.sell_price") <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
                                    </td>
                                @endcan
                                <td class="purchase-subtotal py-2 pr-3 text-right font-medium"><span class="purchase-label">{{ __('Total') }}</span>{{ number_format($line['quantity'] * $line['unit_cost'], 2) }}</td>
                                <td class="purchase-remove py-2 text-right"><button type="button" wire:click="removeLine({{ $i }})" class="text-xs text-red-600">{{ __('Remove') }}</button></td>
                            </tr>
                        @empty
                            <tr><td colspan="{{ auth()->user()->can('items.edit') ? 7 : 6 }}" class="py-6 text-center text-gray-500">{{ __('Scan or search to add items.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="ml-auto w-full max-w-md rounded-lg border border-gray-200 bg-gray-50 p-4 space-y-3">
            <div class="flex justify-between"><span class="text-base font-semibold text-gray-900">{{ __('Total') }}</span><span class="text-lg font-bold text-indigo-600">{{ number_format($total, 2) }}</span></div>
            <div class="flex items-center justify-between gap-2">
                <label class="text-sm font-medium text-gray-700">{{ __('Paid now') }}</label>
                <div class="flex items-center gap-2">
                    @if ($paidEdited)<button type="button" wire:click="payInFull" class="text-xs font-semibold text-indigo-600">{{ __('Full') }}</button>@endif
                    <input type="number" min="0" step="0.01" wire:model.blur="paid_now" class="w-32 rounded-md border-0 py-1.5 text-right text-gray-900 ring-1 ring-inset ring-gray-300 sm:text-sm">
                </div>
            </div>
            @error('paid_now') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
            <div class="flex items-center justify-between gap-2">
                <label class="text-sm font-medium text-gray-700">{{ __('Paid by') }}</label>
                <select wire:model="payment_type_id" class="w-40 rounded-md border-0 py-1.5 text-gray-900 ring-1 ring-inset ring-gray-300 sm:text-sm">
                    <option value="">—</option>
                    @foreach ($paymentTypes as $type)<option value="{{ $type->id }}">{{ $type->name }}</option>@endforeach
                </select>
@error('payment_type_id') <span class="block text-xs text-red-600 mt-1">{{ $message }}</span> @enderror
            </div>
            @php $owe = max(0, round($total - $paid_now, 2)); @endphp
            @if ($owe > 0)
                <div class="rounded-md border border-amber-200 bg-amber-50 p-3 space-y-2">
                    <div class="flex justify-between"><span class="text-sm font-semibold text-amber-900">{{ __('Credit (to pay)') }}</span><span class="text-base font-bold text-amber-700">{{ number_format($owe, 2) }}</span></div>
                    <div class="flex items-center justify-between gap-2">
                        <label class="text-xs font-medium text-amber-900">{{ __('Due date') }}</label>
                        <input type="date" wire:model="due_date" class="w-40 rounded-md border-0 py-1 text-gray-900 ring-1 ring-inset ring-amber-300 sm:text-sm">
@error('due_date') <span class="block text-xs text-red-600 mt-1">{{ $message }}</span> @enderror
                    </div>
                </div>
            @endif
            <button type="submit" class="w-full rounded-md bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-500">{{ __('Save purchase') }}</button>
        </div>
    </form>
</div>
