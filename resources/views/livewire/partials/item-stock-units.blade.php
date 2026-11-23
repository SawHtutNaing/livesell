<div class="col-span-full mt-6 overflow-x-auto">
    <table class="min-w-full text-sm">
        <thead><tr class="bg-indigo-50 text-left">
            @foreach (['Unit', 'Left Stock', 'Buy price', 'Retail price', 'Medium price', 'Wholesale price'] as $label)
                <th class="p-2 font-medium">{{ __($label) }}</th>
            @endforeach
        </tr></thead>
        <tbody>
            @foreach (['Pcs', 'Dozen'] as $unitName)
                <tr wire:key="stock-form-{{ $editing?->id ?? 'new' }}-{{ $unitName }}">
                    <th class="p-2 text-left">{{ $unitName }}</th>
                    @foreach (['stock', 'cost', 'retail', 'medium', 'wholesale'] as $field)
                        <td class="p-2 align-top">
                            <input type="number" min="0" step="{{ $field === 'stock' ? '1' : '0.01' }}"
                                aria-label="{{ $unitName }} {{ __(['stock' => 'Quantity', 'cost' => 'Buy price', 'retail' => 'Retail price', 'medium' => 'Medium price', 'wholesale' => 'Wholesale price'][$field]) }}"
                                wire:model="stockUnits.{{ $unitName }}.{{ $field }}"
                                class="w-28 rounded-md border-gray-300 text-sm focus:border-indigo-600 focus:ring-indigo-600">
                            @error('stockUnits.'.$unitName.'.'.$field) <span class="block text-xs text-red-600">{{ $message }}</span> @enderror
                        </td>
                    @endforeach
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
