<div class="p-4 sm:p-6 lg:p-8">
    <div class="sm:flex sm:items-end sm:justify-between gap-4">
        <div>
            <h1 class="text-base font-semibold leading-6 text-gray-900">{{ __('Payables') }}</h1>
            <p class="mt-1 text-sm text-gray-600">{{ __('What the shop still owes its suppliers.') }}</p>
        </div>
        <div class="mt-3 sm:mt-0 sm:w-64">
            @include('partials.supplier-filter')
        </div>
        <input wire:model.live.debounce.300ms="search" type="text" placeholder="{{ __('Search name, phone or PO number') }}" class="mt-3 sm:mt-0 w-full sm:w-64 rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 focus:ring-2 focus:ring-inset focus:ring-indigo-600 sm:text-sm">
    </div>

    <div class="mt-6 grid grid-cols-1 gap-4 sm:grid-cols-3">
        <div class="rounded-lg bg-white p-4 shadow-sm ring-1 ring-gray-200">
            <p class="text-sm text-gray-500">{{ __('Total to pay') }}</p>
            <p class="mt-1 text-2xl font-bold text-gray-900">{{ number_format($total) }}</p>
        </div>
        <div class="rounded-lg bg-white p-4 shadow-sm ring-1 ring-gray-200">
            <p class="text-sm text-gray-500">{{ __('Overdue') }}</p>
            <p class="mt-1 text-2xl font-bold {{ $overdue > 0 ? 'text-red-600' : 'text-gray-900' }}">{{ number_format($overdue) }}</p>
        </div>
        <div class="rounded-lg bg-white p-4 shadow-sm ring-1 ring-gray-200">
            <p class="text-sm text-gray-500">{{ __('Outstanding balances') }}</p>
            <p class="mt-1 text-2xl font-bold text-gray-900">{{ $rows->count() }}</p>
        </div>
    </div>

    <div class="mt-6 overflow-x-auto bg-white shadow-sm ring-1 ring-gray-200 sm:rounded-lg">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-gray-500">{{ __('Supplier') }}</th>
                    <th class="hidden sm:table-cell px-4 py-3 text-left text-xs font-semibold uppercase text-gray-500">{{ __('Purchases') }}</th>
                    <th class="hidden sm:table-cell px-4 py-3 text-left text-xs font-semibold uppercase text-gray-500">{{ __('Since') }}</th>
                    <th class="px-4 py-3 text-right text-xs font-semibold uppercase text-gray-500">{{ __('To pay') }}</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse ($rows as $row)
                    <tr wire:key="pay-{{ $row->key }}">
                        <td class="px-4 py-3">
                            <p class="text-sm font-medium text-gray-900">{{ $row->supplier?->name ?? __('Unknown supplier') }}</p>
                            <p class="text-xs text-gray-500">{{ $row->supplier?->phone ?? $row->unknownPurchase?->purchase_number }}</p>
                        </td>
                        <td class="hidden sm:table-cell px-4 py-3 text-sm text-gray-700">{{ $row->count }}</td>
                        <td class="hidden sm:table-cell px-4 py-3 text-sm text-gray-700">{{ optional($row->oldest)->format('d M Y') }}</td>
                        <td class="px-4 py-3 text-right">
                            <p class="text-sm font-semibold text-gray-900">{{ number_format($row->balance) }}</p>
                            @if ($row->overdue > 0)
                                <p class="text-xs font-medium text-red-600">{{ number_format($row->overdue) }} overdue</p>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-right">
                            <button wire:click="{{ $row->unknownPurchase ? 'openPurchase' : 'open' }}({{ $row->unknownPurchase?->id ?? $row->supplier->id }})" class="rounded-md bg-indigo-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-indigo-500">
                                @can('payables.create') {{ __('Pay') }} @else {{ __('View') }} @endcan
                            </button>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-10 text-center text-sm text-gray-500">{{ __('Nothing is owed to suppliers right now.') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Supplier ledger + pay --}}
    @if ($supplier || $unknownPurchase)
        <div class="fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true">
            <div class="fixed inset-0 bg-gray-500/75" wire:click="close"></div>
            <div class="flex min-h-full items-center justify-center p-4">
                <div class="relative w-full max-w-3xl rounded-lg bg-white shadow-xl">
                    <div class="flex items-start justify-between border-b px-6 py-4">
                        <div>
                            <h3 class="text-lg font-semibold text-gray-900">{{ $supplier?->name ?? __('Unknown supplier') }}</h3>
                            <p class="text-sm text-gray-500">{{ $supplier?->phone ?? $unknownPurchase?->purchase_number }}</p>
                        </div>
                        <div class="text-right">
                            <p class="text-xs uppercase text-gray-500">{{ __('To pay') }}</p>
                            <p class="text-2xl font-bold text-amber-700">{{ number_format($openPurchases->sum(fn ($p) => $p->balance())) }}</p>
                        </div>
                    </div>

                    <div class="max-h-[70vh] overflow-y-auto px-6 py-4 space-y-6">
                        <div>
                            <h4 class="text-sm font-semibold text-gray-900">{{ __('Unpaid purchases') }}</h4>
                            <div class="mt-2 overflow-x-auto">
                                <table class="min-w-full text-sm">
                                    <thead class="text-left text-xs uppercase text-gray-500">
                                        <tr><th class="py-2 pr-3">{{ __('Purchase') }}</th><th class="py-2 pr-3">{{ __('Date') }}</th><th class="py-2 pr-3">{{ __('Due') }}</th><th class="py-2 pr-3 text-right">{{ __('Total') }}</th><th class="py-2 pr-3 text-right">{{ __('Paid') }}</th><th class="py-2 text-right">{{ __('To pay') }}</th></tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-100">
                                        @forelse ($openPurchases as $inv)
                                            <tr>
                                                <td class="py-2 pr-3 font-medium text-gray-900">{{ $inv->purchase_number }}</td>
                                                <td class="py-2 pr-3 text-gray-600">{{ $inv->purchase_date->format('d M Y') }}</td>
                                                <td class="py-2 pr-3 {{ $inv->due_date && $inv->due_date->isPast() && ! $inv->due_date->isToday() ? 'text-red-600 font-medium' : 'text-gray-600' }}">{{ optional($inv->due_date)->format('d M Y') ?? '—' }}</td>
                                                <td class="py-2 pr-3 text-right">{{ number_format($inv->total) }}</td>
                                                <td class="py-2 pr-3 text-right">{{ number_format($inv->paid_amount) }}</td>
                                                <td class="py-2 text-right font-semibold text-amber-700">{{ number_format($inv->balance()) }}</td>
                                            </tr>
                                        @empty
                                            <tr><td colspan="6" class="py-4 text-center text-gray-500">{{ __('All paid.') }}</td></tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        @can('payables.create')
                            @if ($openPurchases->isNotEmpty())
                                <form wire:submit.prevent="pay" class="rounded-lg border border-gray-200 bg-gray-50 p-4 grid grid-cols-1 gap-3 sm:grid-cols-2">
                                    <h4 class="sm:col-span-2 text-sm font-semibold text-gray-900">{{ __('Pay supplier') }}</h4>
                                    <div>
                                        <label class="block text-xs font-medium text-gray-700">{{ __('Amount') }}</label>
                                        <input type="number" step="0.01" min="0" wire:model="amount" class="mt-1 block w-full rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 focus:ring-2 focus:ring-inset focus:ring-indigo-600 sm:text-sm">
                                        @error('amount') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                                    </div>
                                    <div>
                                        <label class="block text-xs font-medium text-gray-700">{{ __('For') }}</label>
                                        @if ($unknownPurchase)
                                            <p class="mt-1 text-sm font-semibold">{{ $unknownPurchase->purchase_number }}</p>
                                        @else
                                            <select wire:model.live="purchase_id" class="mt-1 block w-full rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 sm:text-sm">
                                                <option value="">{{ __('Oldest purchases first') }}</option>
                                                @foreach ($openPurchases as $inv)
                                                    <option value="{{ $inv->id }}">{{ $inv->purchase_number }} — {{ __('To pay :amount', ['amount' => number_format($inv->balance())]) }}</option>
                                                @endforeach
                                            </select>
                                        @endif
                                        @error('purchase_id') <span class="block text-xs text-red-600 mt-1">{{ $message }}</span> @enderror
                                    </div>
                                    <div>
                                        <label class="block text-xs font-medium text-gray-700">{{ __('Paid with') }}</label>
                                        <select wire:model="payment_type_id" class="mt-1 block w-full rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 sm:text-sm">
                                            <option value="">—</option>
                                            @foreach ($paymentTypes as $type)
                                                <option value="{{ $type->id }}">{{ $type->name }}</option>
                                            @endforeach
                                        </select>
@error('payment_type_id') <span class="block text-xs text-red-600 mt-1">{{ $message }}</span> @enderror
                                    </div>
                                    <div>
                                        <label class="block text-xs font-medium text-gray-700">{{ __('Date') }}</label>
                                        <input type="date" wire:model="paid_on" class="mt-1 block w-full rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 sm:text-sm">
@error('paid_on') <span class="block text-xs text-red-600 mt-1">{{ $message }}</span> @enderror
                                    </div>
                                    <div class="sm:col-span-2">
                                        <label class="block text-xs font-medium text-gray-700">{{ __('Note') }}</label>
                                        <input type="text" wire:model="note" class="mt-1 block w-full rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 sm:text-sm">
@error('note') <span class="block text-xs text-red-600 mt-1">{{ $message }}</span> @enderror
                                    </div>
                                    <div class="sm:col-span-2 flex justify-end">
                                        <button type="submit" class="rounded-md bg-green-600 px-4 py-2 text-sm font-semibold text-white hover:bg-green-500">{{ __('Save payment') }}</button>
                                    </div>
                                </form>
                            @endif
                        @endcan

                        <div>
                            <h4 class="text-sm font-semibold text-gray-900">{{ __('Payments') }}</h4>
                            <table class="mt-2 min-w-full text-sm">
                                <tbody class="divide-y divide-gray-100">
                                    @forelse ($payments as $p)
                                        <tr>
                                            <td class="py-2 pr-3 text-gray-600 whitespace-nowrap">{{ $p->paid_on->format('d M Y') }}</td>
                                            <td class="py-2 pr-3 text-gray-900">{{ $p->purchase->purchase_number ?? '' }} <span class="text-gray-500">{{ $p->paymentType->name ?? '' }}</span>
                                                @if ($p->note)<span class="block text-xs text-gray-500">{{ $p->note }}</span>@endif</td>
                                            <td class="py-2 pr-3 text-right font-semibold {{ $p->amount < 0 ? 'text-red-600' : 'text-green-700' }}">{{ number_format($p->amount) }}</td>
                                            <td class="py-2 text-xs text-gray-500">{{ $p->user->name ?? '' }}</td>
                                            <td class="py-2 text-right">
                                                @can('payables.delete')
                                                    <button type="button" wire:click="deletePayment({{ $p->id }})" class="text-xs text-red-600 hover:text-red-800">{{ __('Delete') }}</button>
                                                @endcan
                                            </td>
                                        </tr>
                                    @empty
                                        <tr><td class="py-4 text-center text-gray-500">{{ __('No payments yet.') }}</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div class="flex justify-end border-t px-6 py-3">
                        <button type="button" wire:click="close" class="rounded-md bg-white px-3 py-2 text-sm font-semibold text-gray-700 ring-1 ring-inset ring-gray-300 hover:bg-gray-50">{{ __('Close') }}</button>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
