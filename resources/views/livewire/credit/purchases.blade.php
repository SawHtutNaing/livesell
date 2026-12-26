<div class="p-4 sm:p-6 lg:p-8">
    <div class="sm:flex sm:items-center sm:justify-between">
        <div>
            <h1 class="text-base font-semibold leading-6 text-gray-900">{{ __('Purchases') }}</h1>
            <p class="mt-1 text-sm text-gray-600">{{ __('Stock bought from suppliers, paid or on credit.') }}</p>
        </div>
        @can('purchases.create')
            <a href="{{ route('purchases.create') }}" wire:navigate class="mt-3 sm:mt-0 inline-flex rounded-md bg-indigo-600 px-3 py-2 text-sm font-semibold text-white hover:bg-indigo-500">{{ __('+ New purchase') }}</a>
        @endcan
    </div>

    <div class="mt-6 grid grid-cols-2 gap-3 sm:grid-cols-4">
        @include('partials.supplier-filter', ['filterModel' => 'supplier_id'])
        <select wire:model.live="status" class="rounded-md border-0 py-1.5 text-gray-900 ring-1 ring-inset ring-gray-300 sm:text-sm">
            <option value="">{{ __('Paid and unpaid') }}</option>
            <option value="unpaid">{{ __('Not fully paid') }}</option>
            <option value="paid">{{ __('Paid') }}</option>
        </select>
        <input type="date" wire:model.live="startDate" class="rounded-md border-0 py-1.5 text-gray-900 ring-1 ring-inset ring-gray-300 sm:text-sm">
        <input type="date" wire:model.live="endDate" class="rounded-md border-0 py-1.5 text-gray-900 ring-1 ring-inset ring-gray-300 sm:text-sm">
    </div>

    <div class="mt-4 overflow-x-auto bg-white shadow-sm ring-1 ring-gray-200 sm:rounded-lg">
        <table class="min-w-full divide-y divide-gray-200 text-sm">
            <thead class="bg-gray-50 text-left text-xs font-semibold uppercase text-gray-500">
                <tr><th class="px-4 py-3">{{ __('Purchase') }}</th><th class="px-4 py-3">{{ __('Supplier') }}</th><th class="hidden sm:table-cell px-4 py-3 text-right">{{ __('Total') }}</th><th class="hidden sm:table-cell px-4 py-3 text-right">{{ __('Paid') }}</th><th class="px-4 py-3 text-right">{{ __('To pay') }}</th><th class="px-4 py-3"></th></tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse ($purchases as $p)
                    <tr wire:key="pur-{{ $p->id }}">
                        <td class="px-4 py-3"><button type="button" wire:click="toggle({{ $p->id }})" class="font-medium text-indigo-700">{{ $p->purchase_number }}</button>
                            @can('purchases.edit')
                                <a class="ml-2 inline-flex min-h-10 items-center font-semibold text-indigo-600" href="{{ route('purchases.edit', $p) }}" wire:navigate>{{ __('Edit') }}</a>
                            @endcan<p class="text-xs text-gray-500">{{ $p->purchase_date->format('d M Y') }}</p></td>
                        <td class="px-4 py-3 text-gray-900">{{ $p->supplierLabel() }}</td>
                        <td class="hidden sm:table-cell px-4 py-3 text-right">{{ number_format($p->total) }}</td>
                        <td class="hidden sm:table-cell px-4 py-3 text-right">{{ number_format($p->paid_amount) }}</td>
                        <td class="px-4 py-3 text-right font-semibold {{ $p->balance() > 0 ? 'text-amber-700' : 'text-green-700' }}">{{ $p->balance() > 0 ? number_format($p->balance()) : __('Paid') }}</td>
                        <td class="px-4 py-3 text-right whitespace-nowrap">
                            @if ($p->balance() > 0)
                                @can('payables.list')<a href="{{ route('payables.index', $p->supplier_id === null ? ['purchase' => $p->id] : ['supplier' => $p->supplier_id]) }}" wire:navigate class="text-xs font-semibold text-indigo-600">{{ __('Pay') }}</a>@endcan
                            @elseif ($p->supplier_id === null && $p->paid_amount > 0)
                                @can('payables.list')<a href="{{ route('payables.index', ['purchase' => $p->id]) }}" wire:navigate class="text-xs font-semibold text-indigo-600">{{ __('Payments') }}</a>@endcan
                            @endif
                            @can('labels.list')<a href="{{ route('labels.index', ['purchase' => $p->id]) }}" wire:navigate class="ml-3 text-xs font-semibold text-gray-700">{{ __('Stickers') }}</a>@endcan
                            @can('purchases.delete')<button type="button" wire:click="delete({{ $p->id }})" class="ml-3 text-xs text-red-600">{{ __('Delete') }}</button>@endcan
                        </td>
                    </tr>
                    @if ($openId === $p->id)
                        <tr class="bg-gray-50"><td colspan="6" class="px-4 py-3">
                            <ul class="space-y-1">
                                @foreach ($p->items as $line)
                                    <li class="flex justify-between text-gray-700"><span>{{ $line->item->name ?? '—' }} × {{ $line->quantity }} @ {{ number_format($line->unit_cost) }}</span><span>{{ number_format($line->quantity * $line->unit_cost) }}</span></li>
                                @endforeach
                            </ul>
                            @if ($p->baht_exchange_rate !== null)<p class="mt-2 text-sm text-gray-700">{{ __('Baht exchange rate') }}: 1 THB = {{ rtrim(rtrim(number_format((float) $p->baht_exchange_rate, 6), '0'), '.') }} MMK</p>@endif
                            @if ($p->note)<p class="mt-2 text-xs text-gray-500">{{ $p->note }}</p>@endif
                        </td></tr>
                    @endif
                @empty
                    <tr><td colspan="6" class="px-4 py-10 text-center text-gray-500">{{ __('No purchases yet.') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $purchases->links() }}</div>
</div>
