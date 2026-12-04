<div class="p-4 sm:p-6 lg:p-8">
    <div class="sm:flex sm:items-center sm:justify-between">
        <div>
            <x-slot name="header"><h1 class="text-base font-semibold leading-6 text-gray-900">{{ __('New purchase') }}</h1></x-slot>
            <p class="mt-1 text-sm text-gray-600">{{ __('Stock goes up when you save. What you don\'t pay now is owed to the supplier.') }}</p>
        </div>
        <a href="{{ route('purchases.index') }}" wire:navigate class="mt-3 sm:mt-0 inline-block text-sm text-gray-600 hover:text-gray-900">{{ __('← Purchases') }}</a>
    </div>

    <form wire:submit.prevent="save" class="mt-6 space-y-6">
        <div class="grid grid-cols-1 gap-4 rounded-lg bg-white p-4 shadow-sm ring-1 ring-gray-200 sm:grid-cols-3">
            <div>
                <label class="block text-sm font-medium text-gray-900">{{ __('Supplier') }}</label>
                <select wire:model="supplier_id" class="mt-1 block w-full rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 sm:text-sm">
                    <option value="">{{ __('Choose…') }}</option>
                    @foreach ($suppliers as $s)
                        <option value="{{ $s->id }}">{{ $s->name }}</option>
                    @endforeach
                </select>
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
                <label class="block text-sm font-medium text-gray-900">{{ __('Note') }}</label>
                <input type="text" wire:model="note" placeholder="{{ __('e.g. supplier\'s voucher no.') }}" class="mt-1 block w-full rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 sm:text-sm">
@error('note') <span class="block text-xs text-red-600 mt-1">{{ $message }}</span> @enderror
            </div>
        </div>

        <div class="rounded-lg bg-white p-4 shadow-sm ring-1 ring-gray-200 space-y-4">
            <h2 class="text-sm font-semibold text-gray-900">{{ __('Items') }}</h2>
            @include('partials.barcode-scan')

            <div class="relative">
                <input type="text" wire:model.live.debounce.300ms="search" placeholder="{{ __('…or search by name / code') }}" class="block w-full rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 sm:text-sm">
                @if ($searchResults)
                    <ul class="absolute z-40 mt-1 w-full rounded-md border border-gray-200 bg-white shadow-lg max-h-60 overflow-y-auto">
                        @foreach ($searchResults as $r)
                            <li wire:click="addItem({{ $r['id'] }})" class="cursor-pointer px-4 py-2 text-sm text-gray-700 hover:bg-brand-500 hover:text-white">{{ $r['name'] }} ({{ $r['code'] }})</li>
                        @endforeach
                    </ul>
                @endif
            </div>
            @error('lines') <span class="text-sm text-red-600">{{ $message }}</span> @enderror

            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="text-left text-xs uppercase text-gray-500">
                        <tr><th class="py-2 pr-3">{{ __('Item') }}</th><th class="py-2 pr-3">{{ __('In stock') }}</th><th class="py-2 pr-3">{{ __('Qty') }}</th><th class="py-2 pr-3">{{ __('Cost each') }}</th><th class="py-2 pr-3 text-right">{{ __('Total') }}</th><th></th></tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($lines as $i => $line)
                            <tr wire:key="pl-{{ $line['item_id'] }}">
                                <td class="py-2 pr-3"><span class="font-medium text-gray-900">{{ $line['name'] }}</span> <span class="text-xs text-gray-500">{{ $line['code'] }}</span>
                                    <select wire:change="setLineUnit({{ $i }}, $event.target.value)" class="mt-1 rounded-md border-gray-300 text-sm">
                                        <option value="">{{ __('Choose a unit.') }}</option>
                                        @foreach ($line['units'] as $u)
                                            <option value="{{ $u['id'] }}" @selected((int) ($line['unit_id'] ?? 0) === (int) $u['id'])>{{ $u['name'] }}</option>
                                        @endforeach
                                    </select>
                                    @error("lines.$i.unit_id") <span class="block text-xs text-red-600">{{ $message }}</span> @enderror

                                </td>
                                <td class="py-2 pr-3 text-gray-600">{{ $line['stock'] }}</td>
                                <td class="py-2 pr-3"><input type="number" min="1" wire:model.blur="lines.{{ $i }}.quantity" class="w-20 rounded-md border-0 py-1 text-gray-900 ring-1 ring-inset ring-gray-300 sm:text-sm"></td>
                                <td class="py-2 pr-3"><input type="number" min="0" step="0.01" wire:model.blur="lines.{{ $i }}.unit_cost" class="w-28 rounded-md border-0 py-1 text-gray-900 ring-1 ring-inset ring-gray-300 sm:text-sm"></td>
                                <td class="py-2 pr-3 text-right font-medium">{{ number_format($line['quantity'] * $line['unit_cost']) }}</td>
                                <td class="py-2 text-right"><button type="button" wire:click="removeLine({{ $i }})" class="text-xs text-red-600">{{ __('Remove') }}</button></td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="py-6 text-center text-gray-500">{{ __('Scan or search to add items.') }}</td></tr>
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
            <button type="submit" class="w-full rounded-md bg-brand-500 px-4 py-2.5 text-sm font-semibold text-white hover:bg-brand-600">{{ __('Save purchase') }}</button>
        </div>
    </form>
</div>
