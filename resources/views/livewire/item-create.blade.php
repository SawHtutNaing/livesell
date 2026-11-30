<div class="max-w-5xl mx-auto">
    <div class="cc-page-header mb-8">
        <div>
            <h1 class="cc-page-title text-gray-900">{{ __('Create Item') }}</h1>
            <p class="cc-page-description">{{ __('Add item details, prices and the names your customers use.') }}</p>
        </div>
        <a href="{{ route('items') }}" wire:navigate class="cc-button cc-button-ghost">{{ __('Back to items') }}</a>
    </div>
    <div class="cc-card p-4 sm:p-6">
        <h2 class="cc-section-title text-gray-900">{{ __('Item details') }}</h2>
            <form wire:submit.prevent="save" class="mt-6 space-y-8">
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
                    <div class="sm:col-span-3">
                        <label for="name" class="block text-sm font-medium leading-6 text-gray-900">{{ __('Item Name') }}</label>
                        <div class="mt-2">
                            <input type="text" wire:model.live="name" id="name" class="block w-full rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 placeholder:text-gray-400 focus:ring-2 focus:ring-inset focus:ring-indigo-600 sm:text-sm sm:leading-6">
                            @error('name') <span class="text-red-600 text-sm mt-2">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <div class="sm:col-span-3">
                        <label for="code" class="block text-sm font-medium leading-6 text-gray-900">{{ __('Code') }}</label>
                        <div class="mt-2">
                            <input type="text" wire:model.live="code" id="code" class="block w-full rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 placeholder:text-gray-400 focus:ring-2 focus:ring-inset focus:ring-indigo-600 sm:text-sm sm:leading-6">
                            @error('code') <span class="text-red-600 text-sm mt-2">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <div class="sm:col-span-3">
                        <label for="barcode" class="block text-sm font-medium leading-6 text-gray-900">{{ __('Barcode') }} <span class="font-normal text-gray-500">{{ __('(optional — scan it here)') }}</span></label>
                        <div class="mt-2">
                            <div class="flex gap-2">
                            <input type="text" wire:model="barcode" x-on:keydown.enter.prevent id="barcode" inputmode="numeric" class="block w-full min-w-0 flex-1 rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 placeholder:text-gray-400 focus:ring-2 focus:ring-inset focus:ring-indigo-600 sm:text-sm sm:leading-6" placeholder="{{ __('Number under the product\'s barcode') }}">
                            <button type="button" wire:click="generateBarcode" class="shrink-0 rounded-md bg-white px-3 py-1.5 text-sm font-semibold text-gray-700 ring-1 ring-inset ring-gray-300 hover:bg-gray-50" title="{{ __('Make a barcode for an item that has none') }}">{{ __('Generate') }}</button>
                            </div>
                            @error('barcode') <span class="text-red-600 text-sm mt-2">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <div class="sm:col-span-3">
                        <label for="low_stock_alert" class="block text-sm font-medium leading-6 text-gray-900">{{ __('Low stock alert') }} <span class="font-normal text-gray-500">{{ __('(optional — warn when pieces left are this or fewer)') }}</span></label>
                        <div class="mt-2">
                            <input type="number" min="0" step="1" inputmode="numeric" wire:model="low_stock_alert" id="low_stock_alert" class="block w-full rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 placeholder:text-gray-400 focus:ring-2 focus:ring-inset focus:ring-indigo-600 sm:text-sm sm:leading-6" placeholder="{{ __('e.g. 5') }}">
                            @error('low_stock_alert') <span class="text-red-600 text-sm mt-2">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <div class="sm:col-span-3">
                        <label for="input_date" class="block text-sm font-medium leading-6 text-gray-900">{{ __('Date') }}</label>
                        <div class="mt-2">
                            <input type="date" wire:model.live="input_date" id="input_date" class="block w-full rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 placeholder:text-gray-400 focus:ring-2 focus:ring-inset focus:ring-indigo-600 sm:text-sm sm:leading-6">
                            @error('input_date') <span class="text-red-600 text-sm mt-2">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <div class="sm:col-span-3">
                        <label for="quantity" class="block text-sm font-medium leading-6 text-gray-900">{{ __('Quantity') }}</label>
                        <div class="mt-2">
                            <input type="number" wire:model.live="quantity" id="quantity" @readonly($sizes) title="{{ $sizes ? __('Total of the sizes') : '' }}" class="block w-full rounded-md border-0 py-1.5 {{ $sizes ? 'bg-gray-100' : '' }} text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 placeholder:text-gray-400 focus:ring-2 focus:ring-inset focus:ring-indigo-600 sm:text-sm sm:leading-6">
                            @error('quantity') <span class="text-red-600 text-sm mt-2">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <div class="sm:col-span-3">
                        <label for="category_id" class="block text-sm font-medium leading-6 text-gray-900">{{ __('Category') }}</label>
                        <div class="mt-2">
                            <select wire:model.live="category_id" id="category_id" class="block w-full rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 placeholder:text-gray-400 focus:ring-2 focus:ring-inset focus:ring-indigo-600 sm:text-sm sm:leading-6">
                                <option value="">{{ __('Select a category') }}</option>
                                @foreach($categories as $category)
                                    <option value="{{ $category->id }}">{{ $category->name }}</option>
                                @endforeach
                            </select>
                            @error('category_id') <span class="text-red-600 text-sm mt-2">{{ $message }}</span> @enderror
                        </div>
                    </div>


                    <div class="sm:col-span-3">
                        <label for="each_price" class="block text-sm font-medium leading-6 text-gray-900">{{ __('Original Price') }}</label>
                        <div class="mt-2">
                            <input type="number" step="0.01" wire:model.live="each_price" id="each_price" class="block w-full rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 placeholder:text-gray-400 focus:ring-2 focus:ring-inset focus:ring-indigo-600 sm:text-sm sm:leading-6">
                            @error('each_price') <span class="text-red-600 text-sm mt-2">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <div class="sm:col-span-3">
                        <label for="total_cost_price" class="block text-sm font-medium leading-6 text-gray-900">{{ __('Total Cost Price') }}</label>
                        <div class="mt-2">
                            <input type="number" step="0.01" wire:model.live="total_cost_price" id="total_cost_price" readonly class="block w-full rounded-md border-0 py-1.5 bg-gray-100 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 placeholder:text-gray-400 focus:ring-2 focus:ring-inset focus:ring-indigo-600 sm:text-sm sm:leading-6">
                        </div>
                    </div>

                    @include('livewire.partials.item-aliases', ['prefix' => 'create_'])

                    @include('livewire.partials.item-prices', ['prefix' => ''])

                    @include('livewire.partials.item-sizes')

                    <div class="sm:col-span-6">
                        <label for="image" class="block text-sm font-medium leading-6 text-gray-900">{{ __('Item Image') }}</label>
                        <div class="mt-2">
                            <input type="file" wire:model="image" id="image" accept="image/*" class="block w-full text-sm text-gray-900 border border-gray-300 rounded-lg cursor-pointer bg-gray-50 focus:outline-none">
                            @error('image') <span class="text-red-600 text-sm mt-2 block">{{ $message }}</span> @enderror
                            <div wire:loading wire:target="image" class="mt-2 text-sm text-gray-600"></div>
                        </div>
                    </div>
                </div>

                <div class="flex flex-wrap items-center justify-end gap-3 border-t border-gray-200 pt-6">
                    <a href="{{ route('items') }}" wire:navigate class="cc-button cc-button-ghost">{{ __('Cancel') }}</a>
                    <button type="submit"
                        wire:loading.attr="disabled"
                        wire:target="image"
                        class="cc-button cc-button-primary">
                        {{ __('Save Item') }}
                    </button>
                    <div wire:loading wire:target="image" class="text-sm text-gray-500"></div>
                </div>
            </form>
        </div>

</div>
