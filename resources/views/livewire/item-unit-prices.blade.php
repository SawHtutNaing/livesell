<div>
    <div class="p-4 sm:p-6 lg:p-8">
        <div class="sm:flex sm:items-center">
            <div class="sm:flex-auto">
                <h1 class="text-base font-semibold leading-6 text-gray-900">{{ __('Item Unit Prices') }}</h1>
                <p class="mt-2 text-sm text-gray-700">{{ __('Manage per-unit prices for each item.') }}</p>
            </div>
        </div>

        {{-- Filters --}}
        <div class="mt-6 grid grid-cols-1 sm:grid-cols-2 gap-4">
            <input wire:model.live.debounce.300ms="search" type="search" placeholder="{{ __('Name, code or category') }}"
                class="block w-full rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 placeholder:text-gray-400 focus:ring-2 focus:ring-inset focus:ring-indigo-600 sm:text-sm sm:leading-6">

            <select wire:model.live="category_id"
                class="block w-full rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 placeholder:text-gray-400 focus:ring-2 focus:ring-inset focus:ring-indigo-600 sm:text-sm sm:leading-6">
                <option value="">{{ __('All Categories') }}</option>
                @foreach($categories as $category)
                    <option value="{{ $category->id }}">{{ $category->name }}</option>
                @endforeach
            </select>
        </div>

        {{-- Items table --}}
        <div class="mt-8 flow-root">
            <div class="-mx-4 -my-2 overflow-x-auto sm:-mx-6 lg:-mx-8">
                <div class="inline-block min-w-full py-2 align-middle sm:px-6 lg:px-8">
                    <div class="shadow-sm ring-1 ring-black ring-opacity-5 sm:rounded-lg">
                        <table class="min-w-full divide-y divide-gray-300">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th scope="col" class="py-3.5 pl-4 pr-3 text-left text-sm font-semibold text-gray-900 sm:pl-6">{{ __('Name') }}</th>
                                    <th scope="col" class="px-3 py-3.5 text-left text-sm font-semibold text-gray-900">{{ __('Code') }}</th>
                                    <th scope="col" class="px-3 py-3.5 text-left text-sm font-semibold text-gray-900">{{ __('Category') }}</th>
                                    <th scope="col" class="px-3 py-3.5 text-left text-sm font-semibold text-gray-900">{{ __('Units Priced') }}</th>
                                    <th scope="col" class="relative py-3.5 pl-3 pr-4 sm:pr-6">
                                        <span class="sr-only">{{ __('Manage') }}</span>
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200 bg-white">
                                @forelse ($items as $item)
                                    <tr wire:key="{{ $item->id }}">
                                        <td class="whitespace-nowrap py-4 pl-4 pr-3 text-sm font-medium text-gray-900 sm:pl-6">{{ $item->name }}</td>
                                        <td class="whitespace-nowrap px-3 py-4 text-sm text-gray-500">{{ $item->code }}</td>
                                        <td class="whitespace-nowrap px-3 py-4 text-sm text-gray-500">{{ $item->category?->name }}</td>
                                        <td class="px-3 py-4 text-sm text-gray-500">
                                            @forelse($item->unitPrices as $pivot)
                                                <span class="inline-flex items-center rounded-md bg-indigo-50 px-2 py-1 text-xs font-medium text-indigo-700 mr-1 mb-1">
                                                    {{ $pivot->unit->name }}: {{ number_format($pivot->price, 2) }}
                                                </span>
                                            @empty
                                                <span class="text-gray-400 text-xs">{{ __('No prices set') }}</span>
                                            @endforelse
                                        </td>
                                        <td class="relative whitespace-nowrap py-4 pl-3 pr-4 text-right text-sm font-medium sm:pr-6">
                                            <button wire:click="openManage({{ $item->id }})" class="rounded-md bg-indigo-600 px-3 py-1.5 text-xs font-semibold text-white shadow-sm hover:bg-indigo-500">
                                                {{ __('Manage Units') }}
                                            </button>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="whitespace-nowrap px-3 py-4 text-sm text-gray-500 text-center">
                                            {{ __('No items found.') }}
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <div class="mt-4">
                {{ $items->links() }}
            </div>
        </div>
    </div>

    {{-- Manage Units Modal --}}
    @if ($managingItem)
        <div class="fixed inset-0 z-50 overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
            <div class="flex min-h-screen items-center justify-center p-4 text-center sm:p-0">
                {{-- Backdrop --}}
                <div class="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity" wire:click="closeManage"></div>

                {{-- Panel --}}
                <div class="relative transform overflow-hidden rounded-lg bg-white text-left shadow-xl transition-all sm:my-8 sm:w-full sm:max-w-2xl p-6">
                    <div class="flex items-start justify-between">
                        <h3 class="text-lg font-medium leading-6 text-gray-900">
                            Manage Unit Prices — {{ $managingItem->name }}
                        </h3>
                        <button wire:click="closeManage" class="text-gray-400 hover:text-gray-500">
                            <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>

                    {{-- Add / Edit form --}}
                    @can($pivotEditingId ? 'item_unit_prices.edit' : 'item_unit_prices.create')
                    <form wire:submit.prevent="savePivot" class="mt-6 grid grid-cols-1 sm:grid-cols-6 gap-4 items-end">
                        <div class="sm:col-span-3">
                            <label for="unit_id" class="block text-sm font-medium leading-6 text-gray-900">{{ __('Unit') }}</label>
                            <div class="mt-2">
                                <select wire:model="unit_id" id="unit_id" class="block w-full rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 focus:ring-2 focus:ring-inset focus:ring-indigo-600 sm:text-sm sm:leading-6">
                                    <option value="">{{ __('Select a unit') }}</option>
                                    @foreach($units as $unit)
                                        <option value="{{ $unit->id }}">{{ $unit->name }}</option>
                                    @endforeach
                                </select>
                                @error('unit_id') <span class="text-red-600 text-sm mt-1 block">{{ $message }}</span> @enderror
                            </div>
                        </div>

                        <div class="sm:col-span-2">
                            <label for="price" class="block text-sm font-medium leading-6 text-gray-900">{{ __('Price') }}</label>
                            <div class="mt-2">
                                <input type="number" step="0.01" wire:model="price" id="price" class="block w-full rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 focus:ring-2 focus:ring-inset focus:ring-indigo-600 sm:text-sm sm:leading-6">
                                @error('price') <span class="text-red-600 text-sm mt-1 block">{{ $message }}</span> @enderror
                            </div>
                        </div>

                        <div class="sm:col-span-1 flex gap-2">
                            <button type="submit" class="w-full rounded-md bg-indigo-600 px-3 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500">
                                {{ $pivotEditingId ? __('Update') : __('Add') }}
                            </button>
                        </div>

                        @if ($pivotEditingId)
                            <div class="sm:col-span-6 -mt-2">
                                <button type="button" wire:click="cancelPivotEdit" class="text-sm font-semibold leading-6 text-gray-600">
                                    {{ __('Cancel edit') }}
                                </button>
                            </div>
                        @endif
                    </form>
                    @endcan

                    {{-- Existing pivot rows --}}
                    <div class="mt-6 flow-root">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead>
                                <tr>
                                    <th class="py-2 text-left text-sm font-semibold text-gray-900">{{ __('Unit') }}</th>
                                    <th class="py-2 text-left text-sm font-semibold text-gray-900">{{ __('Price') }}</th>
                                    <th class="py-2 text-right text-sm font-semibold text-gray-900">{{ __('Actions') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200">
                                @forelse ($managingItem->unitPrices as $pivot)
                                    <tr wire:key="pivot-{{ $pivot->id }}">
                                        <td class="py-2 text-sm text-gray-900">{{ $pivot->unit->name }}</td>
                                        <td class="py-2 text-sm text-gray-500">{{ number_format($pivot->price, 2) }}</td>
                                        <td class="py-2 text-right text-sm font-medium">
                                            @can('item_unit_prices.edit')
                                            <button wire:click="editPivot({{ $pivot->id }})" class="text-indigo-600 hover:text-indigo-900">{{ __('Edit') }}</button>
                                            @endcan
                                            @can('item_unit_prices.delete')
                                            <button wire:click="deletePivot({{ $pivot->id }})" class="ml-4 text-red-600 hover:text-red-900">{{ __('Delete') }}</button>
                                            @endcan
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="3" class="py-4 text-sm text-gray-500 text-center">{{ __('No unit prices set yet.') }}</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
