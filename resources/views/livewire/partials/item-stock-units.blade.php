@php
    $fields = ['stock' => 'Left Stock', 'cost' => 'Buy price'] + \App\Support\ItemSizes::LEVELS;
@endphp
<div class="col-span-full mt-6 overflow-x-auto">
    <table class="cc-stock-unit-form min-w-full text-sm">
        <thead><tr class="bg-indigo-50 text-left">
            @foreach (['Unit', ...array_values($fields)] as $label)
                <th class="p-2 font-medium">{{ __($label) }}</th>
            @endforeach
        </tr></thead>
        <tbody>
            @foreach (['Pcs', 'Dz'] as $unitName)
                <tr wire:key="stock-form-{{ $editing?->id ?? 'new' }}-{{ $unitName }}">
                    <th class="p-2 text-left">{{ $unitName }}</th>
                    @foreach ($fields as $field => $label)
                        <td data-label="{{ __($label) }}" class="p-2 align-top">
                            <input type="number" min="0" step="{{ $field === 'stock' ? '1' : '0.01' }}"
                                aria-label="{{ $unitName }} {{ __($field === 'stock' ? 'Quantity' : $label) }}"
                                wire:model="stockUnits.{{ $unitName }}.{{ $field }}"
                                class="w-28 rounded-md border-gray-300 text-sm focus:border-brand-500 focus:ring-brand-500">
                            @error('stockUnits.'.$unitName.'.'.$field) <span class="block text-xs text-red-600">{{ $message }}</span> @enderror
                        </td>
                    @endforeach
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
