<div>
    <div>
        <div class="sm:flex sm:items-center">
            <div class="sm:flex-auto">
                <x-slot name="header"><h1 class="text-base font-semibold leading-6 text-gray-900">{{ __('Create User') }}</h1></x-slot>
                <p class="mt-2 text-sm text-gray-700">{{ __('Create a new user account.') }}</p>
            </div>
        </div>

        <div class="mt-8 bg-white p-6 rounded-lg shadow-md">
            <form wire:submit.prevent="save" class="mt-6 space-y-6">
                <div class="grid grid-cols-1 gap-x-6 gap-y-8 sm:grid-cols-6">
                    <div class="sm:col-span-3">
                        <label for="name" class="block text-sm font-medium leading-6 text-gray-900">{{ __('Name') }}</label>
                        <input type="text" wire:model.live="name" id="name" class="mt-2 block w-full rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 focus:ring-2 focus:ring-inset focus:ring-brand-500 sm:text-sm">
                        @error('name') <span class="text-red-600 text-sm mt-1">{{ $message }}</span> @enderror
                    </div>

                    <div class="sm:col-span-3">
                        <label for="username" class="block text-sm font-medium leading-6 text-gray-900">{{ __('Username') }}</label>
                        <input type="text" autocapitalize="none" spellcheck="false" wire:model="username" id="username" class="mt-2 block w-full rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 focus:ring-2 focus:ring-inset focus:ring-brand-500 sm:text-sm">
                        @error('username') <span class="text-red-600 text-sm mt-1">{{ $message }}</span> @enderror
                    </div>

                    <div class="sm:col-span-3">
                        <label for="pin" class="block text-sm font-medium leading-6 text-gray-900">{{ __('PIN') }}</label>
                        <input type="password" inputmode="numeric" minlength="6" maxlength="12" autocomplete="new-password" wire:model="pin" id="pin" class="mt-2 block w-full rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 focus:ring-2 focus:ring-inset focus:ring-brand-500 sm:text-sm">
                        @error('pin') <span class="text-red-600 text-sm mt-1">{{ $message }}</span> @enderror
                    </div>

                    <div class="sm:col-span-3"><label for="pin_confirmation" class="block text-sm font-medium text-gray-900">{{ __('Confirm PIN') }}</label><input id="pin_confirmation" wire:model="pin_confirmation" type="password" inputmode="numeric" minlength="6" maxlength="12" autocomplete="new-password" class="mt-2 block w-full rounded-lg border-gray-300"></div>
                    <div class="sm:col-span-3">
                        <label for="role_id" class="block text-sm font-medium leading-6 text-gray-900">{{ __('Role') }}</label>
                        <select wire:model.live="role_id" id="role_id" class="mt-2 block w-full rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 focus:ring-2 focus:ring-inset focus:ring-brand-500 sm:text-sm">
                            <option value="">{{ __('Select Role') }}</option>
                            @foreach($roles as $role)
                                <option value="{{ $role->id }}">{{ $role->name }}</option>
                            @endforeach
                        </select>
                        @error('role_id') <span class="text-red-600 text-sm mt-1">{{ $message }}</span> @enderror
                    </div>
                </div>

                <div class="flex items-center justify-end gap-x-6">
                    <a href="{{ route('users.index') }}" class="text-sm font-semibold leading-6 text-gray-900">{{ __('Cancel') }}</a>
                    <button type="submit" class="rounded-md bg-brand-500 px-3 py-2 text-sm font-semibold text-white shadow-sm hover:bg-brand-600 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600">
                        {{ __('Save User') }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>