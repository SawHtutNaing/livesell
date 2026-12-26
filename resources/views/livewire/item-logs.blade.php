<div>
    <div class="p-4 sm:p-6 lg:p-8">
        <div class="sm:flex sm:items-center sm:justify-between">
            <div>
                <a href="{{ route('items') }}" wire:navigate class="inline-flex items-center text-sm font-medium text-indigo-600 hover:text-indigo-900">
                    &larr; {{ __('Back to Items') }}
                </a>
                <h1 class="mt-2 text-base font-semibold leading-6 text-gray-900">Stock Log — {{ $item->name }}</h1>
                <p class="mt-1 text-sm text-gray-700">
                    Current price: {{ number_format($item->each_price, 2) }} &middot; Left stock: {{ $item->left_stock }}
                </p>
            </div>
        </div>

        <div class="mt-6 bg-white p-4 sm:p-6 rounded-lg shadow-md">
            <h2 class="text-lg font-medium leading-6 text-gray-900">{{ $editing ? __('Edit Log Entry') : __('Add Log Entry') }}</h2>

            @if ($errors->any())
                <div class="mt-4 rounded-md bg-red-50 p-4">
                    <ul class="list-disc list-inside text-sm text-red-700 space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @can($editing ? 'items.edit' : 'items.create')
            <form wire:submit.prevent="save" class="mt-4 grid grid-cols-1 sm:grid-cols-4 gap-4">
                @if ($item->has_variants)
                    <div class="sm:col-span-4">
                        <label class="block text-sm font-medium text-gray-900">{{ __('Size / Colour') }}</label>
                        <select wire:model="item_variant_id" class="mt-1 block w-full sm:w-72 rounded-md border-0 py-1.5 ring-1 ring-inset ring-gray-300 sm:text-sm">
                            <option value="">{{ __('Choose…') }}</option>
                            @foreach ($item->variants as $v)
                                @if ($v->active || (int) $item_variant_id === $v->id)
                                    <option value="{{ $v->id }}">{{ $v->label ?: __('No size (stock from before)') }} — {{ __(':n left', ['n' => $v->left_stock]) }}</option>
                                @endif
                            @endforeach
                        </select>
                        @error('item_variant_id') <span class="text-red-600 text-xs block">{{ $message }}</span> @enderror
                    </div>
                @endif
                <div>
                    <label class="block text-sm font-medium text-gray-900">{{ __('Type') }}</label>
                    <select wire:model.live="type" class="mt-1 block w-full rounded-md border-0 py-1.5 ring-1 ring-inset ring-gray-300 sm:text-sm">
                        <option value="in">{{ __('Stock In') }}</option>
                        <option value="out">{{ __('Stock Out') }}</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-900">{{ __('Quantity') }}</label>
                    <input type="number" min="1" wire:model.live="quantity" class="mt-1 block w-full rounded-md border-0 py-1.5 ring-1 ring-inset ring-gray-300 sm:text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-900">{{ __('Each Price') }}</label>
                    <input type="number" step="0.01" wire:model.live="each_price" class="mt-1 block w-full rounded-md border-0 py-1.5 ring-1 ring-inset ring-gray-300 sm:text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-900">{{ __('Total') }}</label>
                    <input type="number" step="0.01" readonly wire:model="total_cost_price" class="mt-1 block w-full rounded-md border-0 py-1.5 bg-gray-100 ring-1 ring-inset ring-gray-300 sm:text-sm">
                </div>
                @if ($type === 'in')
                    @include('partials.optional-supplier')
                    <div class="sm:col-span-2">
                        <label for="stock-baht-rate" class="block text-sm font-medium text-gray-900">{{ __('Baht exchange rate') }}</label>
                        <div class="mt-1 flex items-center gap-2">
                            <span class="shrink-0 text-sm text-gray-600">1 THB =</span>
                            <input id="stock-baht-rate" type="number" min="0.000001" step="0.000001" inputmode="decimal" wire:model="baht_exchange_rate" placeholder="{{ __('Optional') }}" class="block w-full rounded-md border-gray-300 py-1.5 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                            <span class="text-sm text-gray-600">MMK</span>
                        </div>
                        @error('baht_exchange_rate') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
                    </div>
                @endif
                <div class="sm:col-span-4">
                    <label class="block text-sm font-medium text-gray-900">{{ __('Note (optional)') }}</label>
                    <input type="text" wire:model="note" class="mt-1 block w-full rounded-md border-0 py-1.5 ring-1 ring-inset ring-gray-300 sm:text-sm">
                </div>
                <div class="sm:col-span-4 flex justify-end gap-x-4">
                    @if ($editing)
                        <button type="button" wire:click="cancel" class="text-sm font-semibold text-gray-900">{{ __('Cancel') }}</button>
                    @endif
                    <button type="submit" class="rounded-md bg-indigo-600 px-3 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500">
                        {{ $editing ? __('Update log') : __('Add log') }}
                    </button>
                </div>
            </form>
            @endcan
        </div>

        <div class="mt-8">
            <div class="mb-4 sm:w-64">
                @include('partials.supplier-filter')
            </div>
            <!-- Desktop table -->
            <div class="hidden sm:block overflow-x-auto shadow-sm ring-1 ring-black ring-opacity-5 rounded-lg">
                <table class="min-w-full divide-y divide-gray-300">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="py-3.5 pl-4 pr-3 text-left text-sm font-semibold text-gray-900">{{ __('Type') }}</th>
                            <th class="px-3 py-3.5 text-left text-sm font-semibold text-gray-900">{{ __('Quantity') }}</th>
                            <th class="px-3 py-3.5 text-left text-sm font-semibold text-gray-900">{{ __('Each Price') }}</th>
                            <th class="px-3 py-3.5 text-left text-sm font-semibold text-gray-900">{{ __('Baht exchange rate') }}</th>
                            <th class="px-3 py-3.5 text-left text-sm font-semibold text-gray-900">{{ __('Total') }}</th>
                            <th class="px-3 py-3.5 text-left text-sm font-semibold text-gray-900">{{ __('By') }}</th>
                            <th class="px-3 py-3.5 text-left text-sm font-semibold text-gray-900">{{ __('Date') }}</th>
                            <th class="relative py-3.5 pl-3 pr-4"><span class="sr-only">{{ __('Actions') }}</span></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 bg-white">
                        @forelse ($logs as $log)
                            <tr wire:key="{{ $log->id }}">
                                <td class="whitespace-nowrap py-4 pl-4 pr-3 text-sm">
                                    <span class="inline-flex rounded-full px-2 text-xs font-semibold {{ $log->type === 'in' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' }}">
                                        {{ strtoupper($log->type) }}
                                    </span>
                                    @if ($log->type === 'in')
                                        <p class="mt-1 text-xs text-gray-500">{{ $log->stockSupplierName() ?? __('Unknown supplier') }}</p>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-3 py-4 text-sm text-gray-500">{{ $log->quantity }}@if ($item->has_variants && $log->variant?->label) <span class="ml-1 rounded bg-gray-100 px-1.5 py-0.5 text-xs text-gray-700">{{ $log->variant->label }}</span>@endif</td>
                                <td class="whitespace-nowrap px-3 py-4 text-sm text-gray-500">{{ number_format($log->each_price, 2) }}</td>
                                <td class="whitespace-nowrap px-3 py-4 text-sm text-gray-500">{{ $log->baht_exchange_rate !== null ? '1 THB = '.rtrim(rtrim(number_format((float) $log->baht_exchange_rate, 6), '0'), '.').' MMK' : '—' }}</td>
                                <td class="whitespace-nowrap px-3 py-4 text-sm text-gray-500">{{ number_format($log->total_cost_price, 2) }}</td>
                                <td class="whitespace-nowrap px-3 py-4 text-sm text-gray-500">{{ $log->user?->name ?? __('System') }}</td>
                                <td class="whitespace-nowrap px-3 py-4 text-sm text-gray-500">{{ $log->created_at->format('d/m/Y H:i') }}</td>
                                <td class="whitespace-nowrap py-4 pl-3 pr-4 text-right text-sm font-medium">
                                    @if ($log->purchaseItem)
                                        @can('purchases.edit')
                                            <a href="{{ route('purchases.edit', $log->purchaseItem->purchase_id) }}#line-{{ $log->purchaseItem->id }}" class="inline-flex min-h-10 items-center text-indigo-600">{{ __('Edit') }} · {{ $log->purchaseItem->purchase?->purchase_number }}</a>
                                        @else
                                            {{ $log->purchaseItem->purchase?->purchase_number }}
                                        @endcan
                                    @else
                                        @can('items.edit')
                                        <button wire:click="edit({{ $log->id }})" class="text-indigo-600 hover:text-indigo-900">{{ __('Edit') }}</button>
                                        @endcan
                                        @can('items.delete')
                                        <button wire:click="delete({{ $log->id }})" class="ml-4 text-red-600 hover:text-red-900">{{ __('Delete') }}</button>
                                        @endcan
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="px-3 py-4 text-sm text-gray-500 text-center">{{ __('No log entries yet.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Mobile cards -->
            <div class="sm:hidden space-y-3">
                @forelse ($logs as $log)
                    <div wire:key="mobile-{{ $log->id }}" class="bg-white rounded-lg shadow-sm ring-1 ring-black ring-opacity-5 p-4">
                        @if ($log->type === 'in')
                            <p class="mb-2 text-sm text-gray-700">{{ __('Supplier') }} · {{ $log->stockSupplierName() ?? __('Unknown supplier') }}</p>
                        @endif
                        @if ($log->baht_exchange_rate !== null)
                            <p class="mb-2 text-sm text-gray-700">{{ __('Baht exchange rate') }}: 1 THB = {{ rtrim(rtrim(number_format((float) $log->baht_exchange_rate, 6), '0'), '.') }} MMK</p>
                        @endif
                        <div class="flex items-center justify-between">
                            <span class="inline-flex rounded-full px-2 text-xs font-semibold {{ $log->type === 'in' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' }}">
                                {{ strtoupper($log->type) }}
                            </span>
                            <span class="text-xs text-gray-500">{{ $log->created_at->format('d/m/Y H:i') }}</span>
                        </div>
                        <dl class="mt-2 grid grid-cols-2 gap-2 text-sm">
                            <div><dt class="text-gray-500">{{ __('Quantity') }}</dt><dd class="font-medium">{{ $log->quantity }}</dd></div>
                            <div><dt class="text-gray-500">{{ __('Each Price') }}</dt><dd class="font-medium">{{ number_format($log->each_price, 2) }}</dd></div>
                            <div><dt class="text-gray-500">{{ __('Total') }}</dt><dd class="font-medium">{{ number_format($log->total_cost_price, 2) }}</dd></div>
                            <div><dt class="text-gray-500">{{ __('By') }}</dt><dd class="font-medium">{{ $log->user?->name ?? __('System') }}</dd></div>
                        </dl>
                        <div class="mt-3 flex justify-end gap-x-4 text-sm font-medium">
                            @if ($log->purchaseItem)
                                @can('purchases.edit')
                                    <a href="{{ route('purchases.edit', $log->purchaseItem->purchase_id) }}#line-{{ $log->purchaseItem->id }}" class="inline-flex min-h-10 items-center text-indigo-600">{{ __('Edit') }} · {{ $log->purchaseItem->purchase?->purchase_number }}</a>
                                @else
                                    {{ $log->purchaseItem->purchase?->purchase_number }}
                                @endcan
                            @else
                                @can('items.edit')
                                <button wire:click="edit({{ $log->id }})" class="text-indigo-600">{{ __('Edit') }}</button>
                                @endcan
                                @can('items.delete')
                                <button wire:click="delete({{ $log->id }})" class="text-red-600">{{ __('Delete') }}</button>
                                @endcan
                            @endif
                        </div>
                    </div>
                @empty
                    <p class="text-sm text-gray-500 text-center py-4">{{ __('No log entries yet.') }}</p>
                @endforelse
            </div>

                       <div class="mt-4 bg-white px-4 py-3 rounded-lg shadow-sm ring-1 ring-black ring-opacity-5">
                {{ $logs->links() }}
            </div>
        </div>
    </div>
</div>
