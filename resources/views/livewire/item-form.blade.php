<div class="mx-auto max-w-5xl">
    <x-slot name="header"><h1>{{ $editing ? __('Edit Item') : __('Create Item') }}</h1></x-slot>
    <a href="{{ route('items') }}" wire:navigate class="inline-flex items-center gap-2 text-sm font-medium text-gray-600 hover:text-brand-700">&larr; {{ __('Back to items') }}</a>
    <section class="cc-panel mt-5 p-5 sm:p-6">
        <h2 class="text-lg font-semibold text-gray-900">{{ $editing ? __('Edit Item') : __('Create Item') }}</h2>
        <p class="mt-1 text-sm text-gray-500">{{ __('Set stock and prices separately for Pcs and Dz.') }}</p>
            <form wire:submit.prevent="save" class="mt-6 space-y-6">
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
                            <input type="text" wire:model.live="name" id="name" class="block w-full rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 placeholder:text-gray-400 focus:ring-2 focus:ring-inset focus:ring-brand-500 sm:text-sm sm:leading-6">
                            @error('name') <span class="text-red-600 text-sm mt-2">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <div class="sm:col-span-3">
                        <label for="code" class="block text-sm font-medium leading-6 text-gray-900">{{ __('Code') }}</label>
                        <div class="mt-2">
                            <input type="text" wire:model.live="code" id="code" class="block w-full rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 placeholder:text-gray-400 focus:ring-2 focus:ring-inset focus:ring-brand-500 sm:text-sm sm:leading-6">
                            @error('code') <span class="text-red-600 text-sm mt-2">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <div class="sm:col-span-3">
                        <label for="barcode" class="block text-sm font-medium leading-6 text-gray-900">{{ __('Barcode') }} <span class="font-normal text-gray-500">{{ __('(optional — scan it here)') }}</span></label>
                        <div class="mt-2">
                            <div class="flex gap-2">
                            <input type="text" wire:model="barcode" x-on:keydown.enter.prevent id="barcode" inputmode="numeric" class="block w-full min-w-0 flex-1 rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 placeholder:text-gray-400 focus:ring-2 focus:ring-inset focus:ring-brand-500 sm:text-sm sm:leading-6" placeholder="{{ __('Number under the product\'s barcode') }}">
                            @if ($barcodeToolsEnabled)<button type="button" wire:click="generateBarcode" class="shrink-0 rounded-md bg-white px-3 py-1.5 text-sm font-semibold text-gray-700 ring-1 ring-inset ring-gray-300 hover:bg-gray-50" title="{{ __('Make a barcode for an item that has none') }}">{{ __('Generate') }}</button>@endif
                            </div>
                            @error('barcode') <span class="text-red-600 text-sm mt-2">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <div class="sm:col-span-3">
                        <label for="low_stock_alert" class="block text-sm font-medium leading-6 text-gray-900">{{ __('Low stock alert') }} <span class="font-normal text-gray-500">{{ __('(optional — warn when pieces left are this or fewer)') }}</span></label>
                        <div class="mt-2">
                            <input type="number" min="0" step="1" inputmode="numeric" wire:model="low_stock_alert" id="low_stock_alert" class="block w-full rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 placeholder:text-gray-400 focus:ring-2 focus:ring-inset focus:ring-brand-500 sm:text-sm sm:leading-6" placeholder="{{ __('e.g. 5') }}">
                            @error('low_stock_alert') <span class="text-red-600 text-sm mt-2">{{ $message }}</span> @enderror
                        </div>
                    </div>


                    <div class="sm:col-span-3">
                        <label for="input_date" class="block text-sm font-medium leading-6 text-gray-900">{{ __('Date') }}</label>
                        <div class="mt-2">
                            <input type="date" wire:model.live="input_date" id="input_date" class="block w-full rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 placeholder:text-gray-400 focus:ring-2 focus:ring-inset focus:ring-brand-500 sm:text-sm sm:leading-6">
                            @error('input_date') <span class="text-red-600 text-sm mt-2">{{ $message }}</span> @enderror
                        </div>
                    </div>



                    <div class="sm:col-span-3">
                        <label for="category_id" class="block text-sm font-medium leading-6 text-gray-900">{{ __('Category') }}</label>
                        <div class="mt-2">
                            <select wire:model.live="category_id" id="category_id" class="block w-full rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 placeholder:text-gray-400 focus:ring-2 focus:ring-inset focus:ring-brand-500 sm:text-sm sm:leading-6">
                                <option value="">{{ __('Select a category') }}</option>
                                @foreach($categories as $category)
                                    <option value="{{ $category->id }}">{{ $category->name }}</option>
                                @endforeach
                            </select>
                            @error('category_id') <span class="text-red-600 text-sm mt-2">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <div class="sm:col-span-3">
                        <label for="owner_id_form" class="block text-sm font-medium leading-6 text-gray-900">{{ __('Owner') }}</label>
                        <div class="mt-2">
                            <input id="owner_id_form" type="text" readonly value="{{ $defaultOwner->name }}" class="block w-full rounded-lg border-gray-200 bg-gray-50 text-gray-700">
                            @error('owner_id_form') <span class="text-red-600 text-sm mt-2">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    @include('livewire.partials.item-stock-units')

                    @if ($itemImagesEnabled)
                    <div class="sm:col-span-6">
                        <label for="image" class="block text-sm font-medium leading-6 text-gray-900">{{ __('Item Image') }}</label>
                        <div class="mt-2">
                            <input type="file" wire:model="image" id="image" accept="image/*" class="block w-full text-sm text-gray-900 border border-gray-300 rounded-lg cursor-pointer bg-gray-50 focus:outline-none">
                            @error('image') <span class="text-red-600 text-sm mt-2 block">{{ $message }}</span> @enderror
                            <div wire:loading wire:target="image" class="mt-2 text-sm text-gray-600"></div>
                        </div>
                    </div>
                    @endif
                </div>

                <div class="flex items-center justify-end gap-x-6">
                    <a href="{{ route('items') }}" wire:navigate class="text-sm font-medium text-gray-600">{{ __('Cancel') }}</a>
                    <button type="submit"
                        wire:loading.attr="disabled"
                        wire:target="save,image"
                        class="rounded-md bg-brand-500 px-3 py-2 text-sm font-semibold text-white shadow-sm hover:bg-brand-600 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600">
                        {{ $editing ? __('Save changes') : __('Save Item') }}
                    </button>
                    <div wire:loading wire:target="image" class="text-sm text-gray-500"></div>
                </div>
            </form>
    </section>
</div>
