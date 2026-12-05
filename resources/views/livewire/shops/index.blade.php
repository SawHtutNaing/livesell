<div class="mx-auto max-w-3xl">
    <x-slot name="header"><h1>{{ __('Shops') }}</h1></x-slot>
    <section class="cc-panel p-5 sm:p-6">
        <div class="flex items-center justify-between gap-4"><h2 class="text-lg font-semibold">{{ __('Default shop') }}</h2><span class="rounded-lg bg-brand-50 px-3 py-1 text-xs font-medium text-brand-700">{{ __('Default') }}</span></div>
        <p class="mt-2 text-sm text-gray-500">{{ __('This shop is selected automatically on every new invoice.') }}</p>
        <form wire:submit="store" class="mt-6 space-y-5">
            <fieldset @cannot('shops.edit') disabled @endcannot class="space-y-5">
                @foreach (['name' => 'Name', 'phone' => 'Phone'] as $field => $label)
                    <div><label for="default-shop-{{ $field }}" class="block text-sm font-medium text-gray-900">{{ __($label) }}</label>
                    <input id="default-shop-{{ $field }}" wire:model="{{ $field }}" type="text" class="mt-2 block w-full rounded-lg border-gray-300">
                    @error($field)<p class="mt-2 text-sm text-red-600">{{ $message }}</p>@enderror</div>
                @endforeach
                @foreach (['address' => 'Address', 'description' => 'Description', 'thankyou_text' => 'Thank You Text'] as $field => $label)
                    <div><label for="default-shop-{{ $field }}" class="block text-sm font-medium text-gray-900">{{ __($label) }}</label>
                    <textarea id="default-shop-{{ $field }}" wire:model="{{ $field }}" rows="2" class="mt-2 block w-full rounded-lg border-gray-300"></textarea>
                    @error($field)<p class="mt-2 text-sm text-red-600">{{ $message }}</p>@enderror</div>
                @endforeach
                <div><label for="default-shop-logo" class="block text-sm font-medium text-gray-900">{{ __('Logo') }}</label>
                    <input id="default-shop-logo" wire:model="logo" type="file" accept="image/*" class="mt-2 block w-full text-sm">
                    @if ($logo)<img src="{{ $logo->temporaryUrl() }}" alt="{{ __('Shop logo') }}" class="mt-3 h-20 w-20 object-contain">
                    @elseif ($existingLogo)<img src="{{ asset('storage/'.$existingLogo) }}" alt="{{ __('Shop logo') }}" class="mt-3 h-20 w-20 object-contain">@endif
                    @error('logo')<p class="mt-2 text-sm text-red-600">{{ $message }}</p>@enderror
                </div>
            </fieldset>
            @can('shops.edit')<button type="submit" wire:loading.attr="disabled" class="cc-button cc-button-primary">{{ __('Save changes') }}</button>@endcan
        </form>
    </section>
</div>
