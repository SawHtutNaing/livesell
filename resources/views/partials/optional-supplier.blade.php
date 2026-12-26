<div class="min-w-0">
    <label for="supplier_id" class="block text-sm font-medium leading-6 text-gray-900">{{ __('Supplier (optional)') }}</label>
    <select id="supplier_id" wire:model="supplier_id" class="mt-2 block w-full rounded-md border-gray-300 py-1.5 text-gray-900 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
        <option value="">{{ __('No supplier selected') }}</option>
        @foreach ($suppliers as $option)
            <option value="{{ $option->id }}">{{ $option->name }}</option>
        @endforeach
    </select>
    @error('supplier_id') <span class="mt-1 block text-sm text-red-600">{{ $message }}</span> @enderror
</div>
