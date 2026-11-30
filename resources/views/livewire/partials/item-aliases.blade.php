<div class="sm:col-span-6 space-y-3 rounded-lg border border-gray-200 bg-gray-50/50 p-4">
    <label for="{{ $prefix }}new-alias" class="block text-sm font-medium text-gray-900">{{ __('Item aliases') }}</label>
    <p class="text-sm text-gray-500">{{ __('Add one name at a time. Customers can use these names to find this item without AI.') }}</p>
    <div class="flex gap-2">
        <input id="{{ $prefix }}new-alias" type="text" wire:model="newAlias" wire:keydown.enter.prevent="addAlias" maxlength="120"
            placeholder="{{ __('Type one alias') }}" class="block min-w-0 flex-1 rounded-md border-gray-300 text-sm">
        <button type="button" wire:click="addAlias" wire:loading.attr="disabled" wire:target="addAlias"
            class="cc-button cc-button-secondary shrink-0 disabled:opacity-40">{{ __('Add alias') }}</button>
    </div>
    @error('newAlias') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
    @error('aliases') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
    <ul class="space-y-2">
        @foreach (array_values($aliases) as $aliasIndex => $alias)
            <li wire:key="{{ $prefix }}alias-{{ $aliasIndex }}" class="flex items-center justify-between gap-3 rounded-md border border-gray-200 bg-white px-3 py-2 text-sm">
                <span class="min-w-0 break-words">{{ is_string($alias) ? $alias : '' }}</span>
                <button type="button" wire:click="removeAlias({{ $aliasIndex }})" class="flex-none min-h-8 rounded px-2 text-red-600 hover:bg-red-50">{{ __('Remove') }}</button>
            </li>
            @error('aliases.' . $aliasIndex) <p class="text-sm text-red-600">{{ $message }}</p> @enderror
        @endforeach
    </ul>
    <p class="text-xs text-gray-500">{{ __('Aliases are saved when you save the item. Up to 30 aliases per item.') }}</p>
</div>
