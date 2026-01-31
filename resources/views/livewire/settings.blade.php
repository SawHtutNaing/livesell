<div>
    <div class="p-4 sm:p-6 lg:p-8">
        <div class="sm:flex sm:items-center">
            <div class="sm:flex-auto">
                <h1 class="text-base font-semibold leading-6 text-gray-900">Settings</h1>
                <p class="mt-2 text-sm text-gray-700">Manage your shop settings here.</p>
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

        <div class="mt-8 bg-white p-6 rounded-lg shadow-md">
            <form wire:submit.prevent="save" class="mt-6 space-y-6">
                <div class="grid grid-cols-1 gap-x-6 gap-y-8 sm:grid-cols-6">
                    <div class="sm:col-span-3">
                        <label for="shop_name_title_one" class="block text-sm font-medium leading-6 text-gray-900">Shop Name (Title One)</label>
                        <input type="text" wire:model.live="shop_name_title_one" id="shop_name_title_one" class="mt-2 block w-full rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 focus:ring-2 focus:ring-inset focus:ring-indigo-600 sm:text-sm">
                        @error('shop_name_title_one') <span class="text-red-600 text-sm mt-1">{{ $message }}</span> @enderror
                    </div>

                    <div class="sm:col-span-3">
                        <label for="shop_name_title_two" class="block text-sm font-medium leading-6 text-gray-900">Shop Name (Title Two - Description)</label>
                        <input type="text" wire:model.live="shop_name_title_two" id="shop_name_title_two" class="mt-2 block w-full rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 focus:ring-2 focus:ring-inset focus:ring-indigo-600 sm:text-sm">
                        @error('shop_name_title_two') <span class="text-red-600 text-sm mt-1">{{ $message }}</span> @enderror
                    </div>

                    <div class="sm:col-span-3">
                        <label for="currency" class="block text-sm font-medium leading-6 text-gray-900">Used Currency</label>
                        <input type="text" wire:model.live="currency" id="currency" class="mt-2 block w-full rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 focus:ring-2 focus:ring-inset focus:ring-indigo-600 sm:text-sm">
                        @error('currency') <span class="text-red-600 text-sm mt-1">{{ $message }}</span> @enderror
                    </div>

                    <div class="sm:col-span-3">
                        <label for="phone_number" class="block text-sm font-medium leading-6 text-gray-900">Phone Number</label>
                        <input type="text" wire:model.live="phone_number" id="phone_number" class="mt-2 block w-full rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 focus:ring-2 focus:ring-inset focus:ring-indigo-600 sm:text-sm">
                        @error('phone_number') <span class="text-red-600 text-sm mt-1">{{ $message }}</span> @enderror
                    </div>

                    <div class="sm:col-span-3">
                        <label for="this_month_target" class="block text-sm font-medium leading-6 text-gray-900">This Month Target</label>
                        <input type="text" wire:model.live="this_month_target" id="this_month_target" class="mt-2 block w-full rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 focus:ring-2 focus:ring-inset focus:ring-indigo-600 sm:text-sm">
                        @error('this_month_target') <span class="text-red-600 text-sm mt-1">{{ $message }}</span> @enderror
                    </div>

                    <div class="sm:col-span-6">
                        <label for="thank_you_text" class="block text-sm font-medium leading-6 text-gray-900">Thank You Text</label>
                        <textarea wire:model.live="thank_you_text" id="thank_you_text" rows="3" class="mt-2 block w-full rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 focus:ring-2 focus:ring-inset focus:ring-indigo-600 sm:text-sm"></textarea>
                        @error('thank_you_text') <span class="text-red-600 text-sm mt-1">{{ $message }}</span> @enderror
                    </div>

                    <div class="sm:col-span-6">
                        <label for="logo" class="block text-sm font-medium leading-6 text-gray-900">Shop Logo</label>
                        <input type="file" wire:model="logo" id="logo" class="mt-2 block w-full text-sm text-gray-900 border border-gray-300 rounded-lg cursor-pointer bg-gray-50 focus:outline-none">
                        @error('logo') <span class="text-red-600 text-sm mt-1">{{ $message }}</span> @enderror

                        @if ($current_logo_path)
                            <p class="mt-2 text-sm text-gray-500">Current Logo:</p>
                            <img src="{{ \Storage::url($current_logo_path) }}" class="mt-2 h-20 w-20 object-contain">
                        @endif

                        @if ($logo)
                            <p class="mt-2 text-sm text-gray-500">New Logo Preview:</p>
                            <img src="{{ $logo->temporaryUrl() }}" class="mt-2 h-20 w-20 object-contain">
                        @endif
                    </div>
                </div>

                <div class="flex items-center justify-end gap-x-6">
                    <button type="submit" class="rounded-md bg-indigo-600 px-3 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600">
                        Save Settings
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
