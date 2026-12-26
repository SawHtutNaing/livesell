<form wire:submit="save" class="mx-auto max-w-3xl space-y-4 py-4">
    <h1 class="cc-page-title">{{ __('Edit purchase') }} · {{ $purchase->purchase_number }}</h1>
    <p class="break-words">{{ $purchase->supplierLabel() }} · {{ $purchase->purchase_date->format('d/m/Y') }}</p>
    @foreach ($purchase->items as $line)
        <section id="line-{{ $line->id }}" wire:key="line-{{ $line->id }}" class="cc-card scroll-mt-20 p-4 target:ring-2 target:ring-indigo-500">
            <h2 class="mb-3 break-words font-semibold">{{ $line->item?->name }} {{ $line->item?->code }} {{ $line->variant?->label }}</h2>
            <div class="grid grid-cols-2 gap-3">
                <label>{{ __('Qty') }}
                    <input class="block w-full" type="number" inputmode="numeric" required min="1" wire:model.blur="lines.{{ $line->id }}.quantity">
                </label>
                <label>{{ __('Buy Price') }}
                    <input class="block w-full" type="number" inputmode="decimal" required min="0" step="0.01" wire:model.blur="lines.{{ $line->id }}.unit_cost">
                </label>
            </div>
        </section>
    @endforeach
    <div class="cc-card space-y-3 p-4">
        <label class="block">1 THB = MMK<input type="number" step="0.000001" class="block w-full" wire:model="rate"></label>
        <label class="block">{{ __('Note (optional)') }}<input class="block w-full" wire:model="note" maxlength="255"></label>
        <p class="font-semibold">{{ __('Total') }} · {{ number_format($total, 2) }}</p>
        <p>{{ __('Paid') }} · {{ number_format($adjustPayment ? $total : $purchase->paid_amount, 2) }}</p>
        <p>{{ __('Balance') }} · {{ number_format($adjustPayment ? 0 : $total - $purchase->paid_amount, 2) }}</p>
        @if ($canAdjust)
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" wire:model.live="adjustPayment">{{ __('Update the original payment to match the new total') }}</label>
        @endif
    </div>
    @foreach ($errors->all() as $error)
        <p role="alert" class="text-sm text-red-600">{{ $error }}</p>
    @endforeach
    <div class="flex justify-end gap-3">
        <a class="cc-button cc-button-ghost" wire:navigate href="{{ route('purchases.index') }}">{{ __('Cancel') }}</a>
        <button class="cc-button cc-button-primary" type="submit">{{ __('Save') }}</button>
    </div>
</form>
