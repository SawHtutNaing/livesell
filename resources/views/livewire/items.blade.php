<div>
    <div class="item-list mx-auto max-w-screen-2xl">
        <div class="cc-page-header">
            <div class="sm:flex-auto">
                <h1 class="cc-page-title text-gray-900">{{ __('Items') }}</h1>
                <p class="cc-page-description">{{ __('A list of all the items in your business.') }}</p>
            </div>
            <div class="cc-toolbar lg:max-w-2xl lg:justify-end">
                @can('labels.list')
                    <a href="{{ route('labels.index') }}" wire:navigate
                       class="cc-button cc-button-ghost">
                        {{ __('Print barcode stickers') }}
                    </a>
                @endcan
                @can('items.edit')
                    <button wire:click="generateMissingBarcodes" type="button"
                        class="block rounded-md bg-white px-3 py-2 text-center text-sm font-semibold text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 hover:bg-gray-50">
                        {{ __('Make missing barcodes') }}
                    </button>
                @endcan
                @can('items.create')
                    <a href="{{ route('items.create') }}" wire:navigate class="cc-button cc-button-primary">{{ __('Create Item') }}</a>
                    <button wire:click="openImport" type="button"
                        class="cc-button cc-button-secondary">
                        {{ __('Import from Excel') }}
                    </button>
                @endcan
                @can('items.delete')
                @can('manage-users')
                    <button wire:click="deleteAll" type="button"
                        class="cc-button border border-red-200 bg-white text-red-600 hover:bg-red-50">
                        <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                        {{ __('Delete all items') }}
                    </button>
                @endcan
                @endcan
                <button wire:click="export" type="button"
                    class="cc-button cc-button-secondary">
                    {{ __('Export to Excel') }}
                </button>
            </div>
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

        {{-- ============ IMPORT FROM EXCEL (popup) ============ --}}
        @can('items.create')
        @if ($showImport)
            <div class="fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true" x-data x-on:keydown.escape.window="$wire.closeImport()">
                <div class="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity" wire:click="closeImport"></div>
                <div class="flex min-h-full items-center justify-center p-4 sm:p-0">
                    <div class="relative w-full rounded-lg bg-white p-6 text-left shadow-xl sm:my-8 sm:max-w-2xl">
                        <div class="flex items-start justify-between gap-4">
                            <h2 class="text-lg font-semibold text-gray-900">{{ __('Import items from Excel') }}</h2>
                            <button type="button" wire:click="closeImport" class="text-2xl leading-none text-gray-400 hover:text-gray-600" aria-label="{{ __('Close') }}">&times;</button>
                        </div>

                        <ol class="mt-4 list-decimal space-y-1 pl-5 text-sm text-gray-700">
                            <li>{{ __('Download the sample Excel file and keep the first row unchanged.') }}</li>
                            <li>{{ __('Use one row per item: Name, Quantity, Buy price, Category, Code and Barcode.') }}</li>
                            <li>{{ __('An existing item name adds the quantity to stock. A supplied buy price updates its cost.') }}</li>
                            <li>{{ __('Category, Code and Barcode are optional. New items get a code and General category when omitted.') }}</li>
                            <li>{{ __('Enter the sell price when creating a sale.') }}</li>
                        </ol>

                        <div class="mt-4 overflow-x-auto rounded-md ring-1 ring-gray-200">
                            <table class="min-w-full text-xs">
                                <thead class="bg-gray-50 text-gray-900">
                                    <tr>
                                        @foreach (\App\Support\ItemImport::sample()[0] as $h)
                                            <th class="px-2 py-1.5 text-left font-semibold">{{ $h }}</th>
                                        @endforeach
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100 text-gray-700">
                                    @foreach (array_slice(\App\Support\ItemImport::sample(), 1, 4) as $row)
                                        <tr>
                                            @foreach ($row as $v)
                                                <td class="px-2 py-1 {{ is_int($v) ? 'text-right tabular-nums' : '' }}">{{ is_int($v) ? number_format($v) : $v }}</td>
                                            @endforeach
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <div class="mt-3">
                            <button type="button" wire:click="downloadSample"
                                    class="rounded-md bg-white px-3 py-2 text-sm font-semibold text-indigo-700 shadow-sm ring-1 ring-inset ring-indigo-200 hover:bg-indigo-50">
                                {{ __('Download sample Excel file') }}
                            </button>
                        </div>

                        <form wire:submit.prevent="import" class="mt-5 space-y-3 border-t border-gray-100 pt-5">
                            <label for="importFile" class="block text-sm font-medium text-gray-900">{{ __('Excel file') }}</label>
                            <input type="file" wire:model="importFile" id="importFile" accept=".xlsx,.xls"
                                   class="block w-full cursor-pointer rounded-lg border border-gray-300 bg-gray-50 text-sm text-gray-900 focus:outline-none">
                            @error('importFile') <span class="block text-sm text-red-600">{{ $message }}</span> @enderror

                            @if ($importErrors)
                                <div class="max-h-60 overflow-y-auto rounded-md bg-red-50 p-3 ring-1 ring-red-200">
                                    <p class="text-sm font-semibold text-red-800">{{ __('Nothing was saved. Fix these rows and upload again:') }}</p>
                                    <ul class="mt-1 list-disc space-y-0.5 pl-5 text-sm text-red-700">
                                        @foreach (array_slice($importErrors, 0, 100) as $e)
                                            <li>{{ $e }}</li>
                                        @endforeach
                                        @if (count($importErrors) > 100)
                                            <li>{{ __('… and :n more', ['n' => count($importErrors) - 100]) }}</li>
                                        @endif
                                    </ul>
                                </div>
                            @endif

                            <div class="flex items-center justify-end gap-x-4 pt-2">
                                <button type="button" wire:click="closeImport" class="text-sm font-semibold text-gray-900">{{ __('Cancel') }}</button>
                                <button type="submit" wire:loading.attr="disabled" wire:target="importFile,import" @disabled(! $importFile)
                                        class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500 disabled:opacity-50">
                                    {{ __('Import') }}
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        @endif
        @endcan

        {{-- ============ CREATE FORM (always visible at top) ============ --}}
        {{-- ============ EDIT MODAL (popup, only when editing) ============ --}}
        @can('items.edit')
        @if ($editing)
        <div class="fixed inset-0 z-50 overflow-y-auto" aria-labelledby="edit-item-modal" role="dialog" aria-modal="true">
            <div class="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity" wire:click="cancel"></div>

            <div class="flex min-h-full items-center justify-center p-4 text-center sm:p-0">
                <div class="relative transform overflow-hidden rounded-lg bg-white text-left shadow-xl transition-all w-full sm:max-w-2xl sm:my-8">
                    <div class="bg-white px-4 pt-5 pb-4 sm:p-6 max-h-[85vh] overflow-y-auto">
                        <div class="flex items-center justify-between mb-4">
                            <h2 class="text-lg font-medium leading-6 text-gray-900">{{ __('Edit Item') }}</h2>
                            <button type="button" wire:click="cancel" class="text-gray-400 hover:text-gray-600">
                                <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                                </svg>
                            </button>
                        </div>

                        <form wire:submit.prevent="save" class="space-y-6">
                            @if ($errors->any())
                                <div class="rounded-md bg-red-50 p-4">
                                    <div class="flex">
                                        <div class="flex-shrink-0">
                                            <svg class="h-5 w-5 text-red-400" viewBox="0 0 20 20" fill="currentColor">
                                                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.28 7.22a.75.75 0 00-1.06 1.06L8.94 10l-1.72 1.72a.75.75 0 101.06 1.06L10 11.06l1.72 1.72a.75.75 0 101.06-1.06L11.06 10l1.72-1.72a.75.75 0 00-1.06-1.06L10 8.94 8.28 7.22z" clip-rule="evenodd" />
                                            </svg>
                                        </div>
                                        <div class="ml-3">
                                            <h3 class="text-sm font-medium text-red-800">{{ __('Please fix the following errors:') }}</h3>
                                            <div class="mt-2 text-sm text-red-700">
                                                <ul class="list-disc list-inside space-y-1">
                                                    @foreach ($errors->all() as $error)
                                                        <li>{{ $error }}</li>
                                                    @endforeach
                                                </ul>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            @endif

                            <div class="grid grid-cols-1 gap-x-6 gap-y-8 sm:grid-cols-6">
                                <div class="sm:col-span-6">
                                    <label class="inline-flex cursor-pointer items-center gap-2 text-sm font-semibold text-gray-900">
                                        <input type="checkbox" wire:model.live="is_service" class="h-4 w-4 rounded border-gray-300 text-indigo-600 focus:ring-indigo-600">
                                        {{ __('Service (no stock or buy price)') }}
                                    </label>
                                    @error('is_service') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
                                </div>
                                <div class="sm:col-span-3">
                                    <label for="edit_name" class="block text-sm font-medium leading-6 text-gray-900">{{ __('Item Name') }}</label>
                                    <div class="mt-2">
                                        <input type="text" wire:model.live="name" id="edit_name" class="block w-full rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 placeholder:text-gray-400 focus:ring-2 focus:ring-inset focus:ring-indigo-600 sm:text-sm sm:leading-6">
                                        @error('name') <span class="text-red-600 text-sm mt-2">{{ $message }}</span> @enderror
                                    </div>
                                </div>

                                <div class="sm:col-span-3">
                                    <label for="edit_code" class="block text-sm font-medium leading-6 text-gray-900">{{ __('Code') }}</label>
                                    <div class="mt-2">
                                        <input type="text" wire:model.live="code" id="edit_code" class="block w-full rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 placeholder:text-gray-400 focus:ring-2 focus:ring-inset focus:ring-indigo-600 sm:text-sm sm:leading-6">
                                        @error('code') <span class="text-red-600 text-sm mt-2">{{ $message }}</span> @enderror
                                    </div>
                                </div>

                                <div class="sm:col-span-3">
                                    <label for="edit_barcode" class="block text-sm font-medium leading-6 text-gray-900">{{ __('Barcode') }} <span class="font-normal text-gray-500">{{ __('(optional — scan it here)') }}</span></label>
                                    <div class="mt-2">
                                        <div class="flex gap-2">
                            <input type="text" wire:model="barcode" x-on:keydown.enter.prevent id="edit_barcode" inputmode="numeric" class="block w-full min-w-0 flex-1 rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 placeholder:text-gray-400 focus:ring-2 focus:ring-inset focus:ring-indigo-600 sm:text-sm sm:leading-6" placeholder="{{ __('Number under the product\'s barcode') }}">
                            <button type="button" wire:click="generateBarcode" class="shrink-0 rounded-md bg-white px-3 py-1.5 text-sm font-semibold text-gray-700 ring-1 ring-inset ring-gray-300 hover:bg-gray-50" title="{{ __('Make a barcode for an item that has none') }}">{{ __('Generate') }}</button>
                            </div>
                                        @error('barcode') <span class="text-red-600 text-sm mt-2">{{ $message }}</span> @enderror
                                    </div>
                                </div>

                                @unless ($is_service)
                                <div class="sm:col-span-3">
                                    @include('partials.optional-supplier')
                                </div>
                                <div class="sm:col-span-3">
                                    <label for="edit_low_stock_alert" class="block text-sm font-medium leading-6 text-gray-900">{{ __('Low stock alert') }} <span class="font-normal text-gray-500">{{ __('(optional — warn when pieces left are this or fewer)') }}</span></label>
                                    <div class="mt-2">
                                        <input type="number" min="0" step="1" inputmode="numeric" wire:model="low_stock_alert" id="edit_low_stock_alert" class="block w-full rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 placeholder:text-gray-400 focus:ring-2 focus:ring-inset focus:ring-indigo-600 sm:text-sm sm:leading-6" placeholder="{{ __('e.g. 5') }}">
                                        @error('low_stock_alert') <span class="text-red-600 text-sm mt-2">{{ $message }}</span> @enderror
                                    </div>
                                </div>
                                @endunless

                                <div class="sm:col-span-3">
                                    <label for="edit_input_date" class="block text-sm font-medium leading-6 text-gray-900">{{ __('Date') }}</label>
                                    <div class="mt-2">
                                        <input type="date" wire:model.live="input_date" id="edit_input_date" class="block w-full rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 placeholder:text-gray-400 focus:ring-2 focus:ring-inset focus:ring-indigo-600 sm:text-sm sm:leading-6">
                                        @error('input_date') <span class="text-red-600 text-sm mt-2">{{ $message }}</span> @enderror
                                    </div>
                                </div>

                                @unless ($is_service)
                                <div class="sm:col-span-3">
                                    <label for="edit_quantity" class="block text-sm font-medium leading-6 text-gray-900">{{ __('Quantity') }}</label>
                                    <div class="mt-2">
                                        <input type="number" min="0" step="1" wire:model.live="quantity" id="edit_quantity"   class="block w-full rounded-md border-0 py-1.5  text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 placeholder:text-gray-400 focus:ring-2 focus:ring-inset focus:ring-indigo-600 sm:text-sm sm:leading-6">
                                        @error('quantity') <span class="text-red-600 text-sm mt-2">{{ $message }}</span> @enderror
                                    </div>
                                </div>
                                @endunless

                                <div class="sm:col-span-3">
                                    <label for="edit_category_id" class="block text-sm font-medium leading-6 text-gray-900">{{ __('Category') }}</label>
                                    <div class="mt-2">
                                        <select wire:model.live="category_id" id="edit_category_id" class="block w-full rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 placeholder:text-gray-400 focus:ring-2 focus:ring-inset focus:ring-indigo-600 sm:text-sm sm:leading-6">
                                            <option value="">{{ __('Select a category') }}</option>
                                            @foreach($categories as $category)
                                                <option value="{{ $category->id }}">{{ $category->name }}</option>
                                            @endforeach
                                        </select>
                                        @error('category_id') <span class="text-red-600 text-sm mt-2">{{ $message }}</span> @enderror
                                    </div>
                                </div>

                                @unless ($is_service)
                                <div class="sm:col-span-3">
                                    <label for="edit_each_price" class="block text-sm font-medium leading-6 text-gray-900">{{ __('Buy Price') }}</label>
                                    <div class="mt-2">
                                        <input type="number" step="0.01" wire:model.live="each_price" id="edit_each_price" class="block w-full rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 placeholder:text-gray-400 focus:ring-2 focus:ring-inset focus:ring-indigo-600 sm:text-sm sm:leading-6">
                                        @error('each_price') <span class="text-red-600 text-sm mt-2">{{ $message }}</span> @enderror
                                    </div>
                                </div>
                                @endunless

                                @unless ($is_service)
                                <div class="sm:col-span-3">
                                    <label for="edit_total_cost_price" class="block text-sm font-medium leading-6 text-gray-900">{{ __('Total Cost Price') }}</label>
                                    <div class="mt-2">
                                        <input type="number" step="0.01" wire:model.live="total_cost_price" id="edit_total_cost_price" readonly class="block w-full rounded-md border-0 py-1.5 bg-gray-100 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 placeholder:text-gray-400 focus:ring-2 focus:ring-inset focus:ring-indigo-600 sm:text-sm sm:leading-6">
                                    </div>
                                </div>
                                @endunless

                                @include('livewire.partials.item-prices', ['prefix' => 'edit_'])
                            </div>

                            <div class="flex items-center justify-end gap-x-6">
                                <button type="button" wire:click="cancel" class="text-sm font-semibold leading-6 text-gray-900">{{ __('Cancel') }}</button>
                                <button type="submit"
                                    wire:loading.attr="disabled"
                                    class="rounded-md bg-indigo-600 px-3 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600">
                                    {{ __('Update Item') }}
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
        @endif
        @endcan

        <div id="item-filters" class="cc-card mt-5 mb-4 grid grid-cols-1 items-center gap-3 p-3 scroll-mt-20 sm:grid-cols-2 xl:grid-cols-5">
            <div class="relative min-w-0 sm:col-span-2">
                <label for="item-search" class="sr-only">{{ __('Name, code or category') }}</label>
                <input id="item-search" wire:model.live.debounce.300ms="search" type="search" placeholder="{{ __('Name, code or category') }}"
                    class="block w-full pr-10">
                <svg class="pointer-events-none absolute right-3 top-3 h-4 w-4 text-gray-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="10.5" cy="10.5" r="6.5" /><path d="m16 16 4 4" /></svg>
            </div>
            <select id="item-category" wire:model.live="categoryFilter" aria-label="{{ __('Category') }}" class="min-w-0 w-full rounded-md border-gray-300 text-sm">
                <option value="">{{ __('All Categories') }}</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}">{{ $category->name }}</option>
                @endforeach
            </select>
            <div class="min-w-0">
                @include('partials.supplier-filter')
            </div>
            <label class="sm:col-span-2 xl:col-span-1 inline-flex min-h-10 cursor-pointer items-center gap-2 rounded-md text-sm text-gray-700">
                <input type="checkbox" wire:model.live="lowStockOnly" class="rounded border-gray-300 text-green-500 focus:ring-green-500">
                {{ __('Only items running low') }}
            </label>
        </div>

        {{-- ============ DESKTOP TABLE ============ --}}
        <div class="hidden sm:block overflow-x-auto">
            <div class="inline-block min-w-full align-middle">
                <div class="overflow-hidden rounded-lg border border-gray-200 bg-white shadow-sm">
                    <table class="min-w-full divide-y divide-gray-300">
                        <thead class="bg-gray-50">
                            <tr>
                                @can('items.list')
                                <th scope="col" class="py-3.5 pl-4 pr-3 text-left text-sm font-semibold text-gray-900 sm:pl-6">{{ __('Stock Log') }}</th>
                                @endcan
                                <th scope="col" class="px-3 py-3.5 text-left text-sm font-semibold text-gray-900">{{ __('Name') }}</th>
                                <th scope="col" class="px-3 py-3.5 text-left text-sm font-semibold text-gray-900">{{ __('Category') }}</th>
                                <th scope="col" class="px-3 py-3.5 text-left text-sm font-semibold text-gray-900">{{ __('Code') }}</th>
                                <th scope="col" class="px-3 py-3.5 text-left text-sm font-semibold text-gray-900">{{ __('Date') }}</th>
                                <th scope="col" class="px-3 py-3.5 text-left text-sm font-semibold text-gray-900">{{ __('Quantity') }}</th>
                                <th scope="col" class="px-3 py-3.5 text-left text-sm font-semibold text-gray-900">{{ __('Left Stock') }}</th>
                                <th scope="col" class="px-3 py-3.5 text-left text-sm font-semibold text-gray-900">{{ __('Buy Price') }}</th>
                                <th scope="col" class="relative py-3.5 pl-3 pr-4 sm:pr-6">
                                    @can('items.list')<span class="sr-only">{{ __('Edit') }}</span>@endcan
                                </th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 bg-white">
                            @forelse ($items as $item)
                                <tr wire:key="{{ $item->id }}">
                                    @can('items.list')
                                    <td class="whitespace-nowrap py-4 pl-4 pr-3 text-sm sm:pl-6">
                                        @unless ($item->is_service)
                                        <a href="{{ route('items.logs', $item) }}" wire:navigate
                                           class="inline-flex items-center rounded-md bg-gray-50 px-2 py-1 text-xs font-medium text-gray-700 ring-1 ring-inset ring-gray-300 hover:bg-gray-100">
                                            {{ __('Log') }}
                                        </a>
                                        @endunless
                                    </td>
                                    @endcan
                                    <td class="py-4 pl-4 pr-3 text-sm font-medium text-gray-900">
                                        {{ $item->name }} @if ($item->is_service)<span class="ml-1 rounded bg-indigo-50 px-2 py-0.5 text-xs font-medium text-indigo-700">{{ __('Service') }}</span>@endif
                                    </td>
                                    <td class="whitespace-nowrap px-3 py-4 text-sm text-gray-500">{{ $item->category?->name }}@unless ($item->is_service)<span class="block text-xs text-gray-500">{{ __('Supplier') }} · {{ $item->supplierLabel() }}</span>@endunless</td>
                                    <td class="whitespace-nowrap px-3 py-4 font-mono text-sm text-gray-500">{{ $item->code }}</td>
                                    <td class="whitespace-nowrap px-3 py-4 text-sm text-gray-500">{{ $item->input_date?->format('d/m/Y') ?? '—' }}</td>
                                    <td class="whitespace-nowrap px-3 py-4 text-sm text-gray-500">{{ $item->is_service ? '—' : $item->quantity }}</td>
                                    <td class="whitespace-nowrap px-3 py-4 text-sm text-gray-500">{{ $item->is_service ? '—' : $item->left_stock }}
                                        @if (! $item->is_service && $item->low_stock_alert !== null && $item->left_stock <= $item->low_stock_alert)
                                            <span class="ml-1 inline-flex items-center rounded-full bg-red-50 px-2 py-0.5 text-xs font-medium text-red-700 ring-1 ring-inset ring-red-600/20" title="Alert at {{ $item->low_stock_alert }}">{{ __('Low') }}</span>
                                        @endif
                                    </td>
                                    <td class="whitespace-nowrap px-3 py-4 text-sm text-gray-500">{{ $item->is_service ? '—' : number_format($item->each_price, 2) }}</td>
                                    <td class="relative whitespace-nowrap py-4 pl-3 pr-4 text-right text-sm font-medium sm:pr-6">
                                        @can('items.list')
                                        @can('labels.list')
                                        <a href="{{ route('labels.index', ['items' => $item->id]) }}" wire:navigate class="mr-4 text-gray-700 hover:text-gray-900">{{ __('Sticker') }}</a>
                                        @endcan
                                        @can('items.edit')
                                        <button wire:click="edit({{ $item->id }})" class="text-indigo-600 hover:text-indigo-900">{{ __('Edit') }}</button>
                                        @endcan
                                        @can('items.delete')
                                        <button wire:click="delete({{ $item->id }})" class="ml-4 text-red-600 hover:text-red-900">{{ __('Delete') }}</button>
                                        @endcan
                                        @endcan
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="9" class="px-6 py-12 text-sm text-gray-500 text-center">{{ __('No items found.') }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

        </div>

        {{-- ============ MOBILE CARDS ============ --}}
        <div class="item-cards sm:hidden space-y-3 mt-4">
            @forelse ($items as $item)
                <div wire:key="mobile-{{ $item->id }}" class="bg-white rounded-lg shadow-sm ring-1 ring-black ring-opacity-5 p-4">
                    <div class="flex gap-3">
                        <div class="min-w-0">
                            <p class="text-sm font-medium text-gray-900 break-words">{{ $item->name }} @if ($item->is_service)<span class="ml-1 rounded bg-indigo-50 px-2 py-0.5 text-xs font-medium text-indigo-700">{{ __('Service') }}</span>@endif</p>
                            <p class="text-xs text-gray-500">{{ $item->code }} &middot; {{ $item->category?->name }}@unless ($item->is_service)<span class="block text-xs text-gray-500">{{ __('Supplier') }} · {{ $item->supplierLabel() }}</span>@endunless</p>
                            <p class="text-xs text-gray-500">{{ $item->input_date?->format('d/m/Y') ?? '—' }}</p>
                        </div>
                    </div>
                    <dl class="mt-3 grid grid-cols-3 gap-2 text-sm">
                        <div><dt class="text-gray-500 text-xs">{{ __('Qty') }}</dt><dd class="font-medium">{{ $item->is_service ? '—' : $item->quantity }}</dd></div>
                        <div><dt class="text-gray-500 text-xs">{{ __('Left') }}</dt><dd class="font-medium">{{ $item->is_service ? '—' : $item->left_stock }}@if (! $item->is_service && $item->low_stock_alert !== null && $item->left_stock <= $item->low_stock_alert) <span class="text-xs font-semibold text-red-600">{{ __('Low') }}</span>@endif</dd></div>
                        <div><dt class="text-gray-500 text-xs">{{ __('Buy Price') }}</dt><dd class="font-medium">{{ $item->is_service ? '—' : number_format($item->each_price, 2) }}</dd></div>
                    </dl>
                    @can('items.list')
                    <div class="item-actions mt-3 flex flex-wrap justify-end gap-x-4 text-sm font-medium">
                        @unless ($item->is_service)
                                        <a href="{{ route('items.logs', $item) }}" wire:navigate class="text-gray-700">{{ __('Log') }}</a>
                                        @endunless
                        @can('labels.list')
                        <a href="{{ route('labels.index', ['items' => $item->id]) }}" wire:navigate class="text-gray-700">{{ __('Sticker') }}</a>
                        @endcan
                        @can('items.edit')
                                        <button wire:click="edit({{ $item->id }})" class="text-indigo-600">{{ __('Edit') }}</button>
                        @endcan
                        @can('items.delete')
                        <button wire:click="delete({{ $item->id }})" class="text-red-600">{{ __('Delete') }}</button>
                        @endcan
                    </div>
                    @endcan
                </div>
            @empty
                <p class="text-sm text-gray-500 text-center py-4">{{ __('No items found.') }}</p>
            @endforelse
        </div>

        @if ($items->hasPages())
            <div class="item-pager cc-card mt-4 px-3 py-2">
                {{ $items->links(data: ['scrollTo' => '#item-filters']) }}
            </div>
        @endif
    </div>
</div>
