<div class="p-4 sm:p-6 lg:p-8">
    <div class="sm:flex sm:items-end sm:justify-between gap-4">
        <div>
            <x-slot name="header"><h1 class="text-base font-semibold leading-6 text-gray-900">{{ __('Suppliers') }}</h1></x-slot>
            <p class="mt-1 text-sm text-gray-600">{{ __('People and companies you buy stock from.') }}</p>
        </div>
        <input wire:model.live.debounce.300ms="search" type="text" placeholder="{{ __('Search name or phone') }}" class="mt-3 sm:mt-0 w-full sm:w-64 rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 focus:ring-2 focus:ring-inset focus:ring-brand-500 sm:text-sm">
    </div>

    @can($editingId ? 'suppliers.edit' : 'suppliers.create')
    <form wire:submit.prevent="save" class="mt-6 grid grid-cols-1 gap-3 rounded-lg bg-white p-4 shadow-sm ring-1 ring-gray-200 sm:grid-cols-4">
        <h2 class="sm:col-span-4 text-sm font-semibold text-gray-900">{{ $editingId ? __('Edit supplier') : __('Add supplier') }}</h2>
        <div>
            <label class="block text-xs font-medium text-gray-700">{{ __('Name') }}</label>
            <input type="text" wire:model="name" class="mt-1 block w-full rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 sm:text-sm">
            @error('name') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
        </div>
        <div>
            <label class="block text-xs font-medium text-gray-700">{{ __('Phone') }}</label>
            <input type="text" wire:model="phone" class="mt-1 block w-full rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 sm:text-sm">
@error('phone') <span class="block text-xs text-red-600 mt-1">{{ $message }}</span> @enderror
        </div>
        <div>
            <label class="block text-xs font-medium text-gray-700">{{ __('Address') }}</label>
            <input type="text" wire:model="address" class="mt-1 block w-full rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 sm:text-sm">
@error('address') <span class="block text-xs text-red-600 mt-1">{{ $message }}</span> @enderror
        </div>
        <div>
            <label class="block text-xs font-medium text-gray-700">{{ __('Note') }}</label>
            <input type="text" wire:model="note" class="mt-1 block w-full rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 sm:text-sm">
@error('note') <span class="block text-xs text-red-600 mt-1">{{ $message }}</span> @enderror
        </div>
        <div class="sm:col-span-4 flex justify-end gap-2">
            @if ($editingId)
                <button type="button" wire:click="cancel" class="rounded-md bg-white px-3 py-2 text-sm font-semibold text-gray-700 ring-1 ring-inset ring-gray-300">{{ __('Cancel') }}</button>
            @endif
            <button type="submit" class="rounded-md bg-brand-500 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-600">{{ $editingId ? __('Update') : __('Add') }}</button>
        </div>
    </form>
    @endcan

    <div class="mt-6 overflow-hidden bg-white shadow-sm ring-1 ring-gray-200 sm:rounded-lg">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-gray-500">{{ __('Supplier') }}</th>
                    <th class="hidden sm:table-cell px-4 py-3 text-left text-xs font-semibold uppercase text-gray-500">{{ __('Address') }}</th>
                    <th class="hidden sm:table-cell px-4 py-3 text-left text-xs font-semibold uppercase text-gray-500">{{ __('Purchases') }}</th>
                    <th class="px-4 py-3 text-right text-xs font-semibold uppercase text-gray-500">{{ __('To pay') }}</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse ($suppliers as $s)
                    <tr wire:key="sup-{{ $s->id }}">
                        <td class="px-4 py-3"><p class="text-sm font-medium text-gray-900">{{ $s->name }}</p><p class="text-xs text-gray-500">{{ $s->phone }}</p></td>
                        <td class="hidden sm:table-cell px-4 py-3 text-sm text-gray-700">{{ $s->address }}</td>
                        <td class="hidden sm:table-cell px-4 py-3 text-sm text-gray-700">{{ $s->purchases_count }}</td>
                        <td class="px-4 py-3 text-right text-sm font-semibold {{ $s->owes > 0 ? 'text-amber-700' : 'text-gray-400' }}">{{ number_format((float) $s->owes) }}</td>
                        <td class="px-4 py-3 text-right text-sm whitespace-nowrap">
                            @can('suppliers.edit')<button wire:click="edit({{ $s->id }})" class="text-indigo-600 hover:text-indigo-900">{{ __('Edit') }}</button>@endcan
                            @can('suppliers.delete')<button wire:click="delete({{ $s->id }})" class="ml-3 text-red-600 hover:text-red-900">{{ __('Delete') }}</button>@endcan
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-10 text-center text-sm text-gray-500">{{ __('No suppliers yet.') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $suppliers->links() }}</div>
</div>
