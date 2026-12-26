<select wire:model.live="{{ $filterModel ?? 'supplierFilter' }}" aria-label="{{ __('Supplier') }}"
        class="block w-full min-w-0 rounded-md border-gray-300 py-1.5 text-sm text-gray-900 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
    <option value="">{{ __('All suppliers') }}</option>
    <option value="known">{{ __('Known suppliers') }}</option>
    <option value="unknown">{{ __('Unknown supplier') }}</option>
    @foreach ($suppliers ?? [] as $option)
        <option value="{{ $option->id }}">{{ $option->name }}</option>
    @endforeach
</select>
