<div class="mx-auto max-w-3xl">
    <x-slot name="header"><h1>{{ __('Owners') }}</h1></x-slot>
    <section class="cc-panel p-5 sm:p-6">
        <div class="flex items-center justify-between gap-4"><h2 class="text-lg font-semibold">{{ __('Default owner') }}</h2><span class="rounded-lg bg-brand-50 px-3 py-1 text-xs font-medium text-brand-700">{{ __('Default') }}</span></div>
        <p class="mt-2 text-sm text-gray-500">{{ __('This owner is used automatically for items and invoices.') }}</p>
        <form wire:submit="store" class="mt-6 space-y-5">
            <fieldset @cannot('owners.edit') disabled @endcannot>
                <label for="default-owner-name" class="block text-sm font-medium text-gray-900">{{ __('Name') }}</label>
                <input id="default-owner-name" wire:model="name" type="text" class="mt-2 block w-full rounded-lg border-gray-300">
                @error('name')<p class="mt-2 text-sm text-red-600">{{ $message }}</p>@enderror
            </fieldset>
            @can('owners.edit')<button type="submit" wire:loading.attr="disabled" class="cc-button cc-button-primary">{{ __('Save changes') }}</button>@endcan
        </form>
    </section>
</div>
