<div class="p-4 sm:p-6 lg:p-8">
    <div class="sm:flex sm:items-end sm:justify-between gap-4">
        <div>
            <x-slot name="header"><h1 class="text-base font-semibold leading-6 text-gray-900">{{ __('Receivables') }}</h1></x-slot>
            <p class="mt-1 text-sm text-gray-600">{{ __('Customers who bought on credit and what they still owe.') }}</p>
        </div>
        <input wire:model.live.debounce.300ms="search" type="text" placeholder="{{ __('Search name or phone') }}" class="mt-3 sm:mt-0 w-full sm:w-64 rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 focus:ring-2 focus:ring-inset focus:ring-brand-500 sm:text-sm">
    </div>

    <div class="mt-6 grid grid-cols-1 gap-4 sm:grid-cols-3">
        <div class="rounded-lg bg-white p-4 shadow-sm ring-1 ring-gray-200">
            <p class="text-sm text-gray-500">{{ __('Total to receive') }}</p>
            <p class="mt-1 text-2xl font-bold text-gray-900">{{ number_format($total) }}</p>
        </div>
        <div class="rounded-lg bg-white p-4 shadow-sm ring-1 ring-gray-200">
            <p class="text-sm text-gray-500">{{ __('Overdue') }}</p>
            <p class="mt-1 text-2xl font-bold {{ $overdue > 0 ? 'text-red-600' : 'text-gray-900' }}">{{ number_format($overdue) }}</p>
        </div>
        <div class="rounded-lg bg-white p-4 shadow-sm ring-1 ring-gray-200">
            <p class="text-sm text-gray-500">{{ __('Customers owing') }}</p>
            <p class="mt-1 text-2xl font-bold text-gray-900">{{ $rows->count() }}</p>
        </div>
    </div>

    <div class="mt-6 overflow-hidden bg-white shadow-sm ring-1 ring-gray-200 sm:rounded-lg">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-gray-500">{{ __('Customer') }}</th>
                    <th class="hidden sm:table-cell px-4 py-3 text-left text-xs font-semibold uppercase text-gray-500">{{ __('Invoices') }}</th>
                    <th class="hidden sm:table-cell px-4 py-3 text-left text-xs font-semibold uppercase text-gray-500">{{ __('Since') }}</th>
                    <th class="px-4 py-3 text-right text-xs font-semibold uppercase text-gray-500">{{ __('Owes') }}</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse ($rows as $row)
                    <tr wire:key="rcv-{{ $row->buyer->id }}">
                        <td class="px-4 py-3">
                            <p class="text-sm font-medium text-gray-900">{{ $row->buyer->name }}</p>
                            <p class="text-xs text-gray-500">{{ $row->buyer->phone }}</p>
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
                            <button wire:click="open({{ $row->buyer->id }})" class="rounded-md bg-brand-500 px-3 py-1.5 text-xs font-semibold text-white hover:bg-brand-600">
                                @can('receivables.create') {{ __('Receive') }} @else {{ __('View') }} @endcan
                            </button>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-10 text-center text-sm text-gray-500">{{ __('No customer owes money right now.') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Customer ledger + receive payment --}}
    @if ($buyer)
        <div class="fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true">
            <div class="fixed inset-0 bg-gray-500/75" wire:click="close"></div>
            <div class="flex min-h-full items-center justify-center p-4">
                <div class="relative w-full max-w-3xl rounded-lg bg-white shadow-xl">
                    <div class="flex items-start justify-between border-b px-6 py-4">
                        <div>
                            <h3 class="text-lg font-semibold text-gray-900">{{ $buyer->name }}</h3>
                            <p class="text-sm text-gray-500">{{ $buyer->phone }}</p>
                        </div>
                        <div class="text-right">
                            <p class="text-xs uppercase text-gray-500">{{ __('Owes') }}</p>
                            <p class="text-2xl font-bold text-amber-700">{{ number_format($openInvoices->sum('balance')) }}</p>
                        </div>
                    </div>

                    <div class="max-h-[70vh] overflow-y-auto px-6 py-4 space-y-6">
                        <div>
                            <h4 class="text-sm font-semibold text-gray-900">{{ __('Unpaid invoices') }}</h4>
                            <div class="mt-2 overflow-x-auto">
                                <table class="min-w-full text-sm">
                                    <thead class="text-left text-xs uppercase text-gray-500">
                                        <tr><th class="py-2 pr-3">{{ __('Invoice') }}</th><th class="py-2 pr-3">{{ __('Date') }}</th><th class="py-2 pr-3">{{ __('Due') }}</th><th class="py-2 pr-3 text-right">{{ __('Total') }}</th><th class="py-2 pr-3 text-right">{{ __('Paid') }}</th><th class="py-2 text-right">{{ __('Owes') }}</th></tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-100">
                                        @forelse ($openInvoices as $inv)
                                            <tr>
                                                <td class="py-2 pr-3 font-medium text-gray-900">{{ $inv->invoice_number }}</td>
                                                <td class="py-2 pr-3 text-gray-600">{{ optional($inv->received_date)->format('d M Y') }}</td>
                                                @php $late = $inv->due_date && $inv->due_date->isPast() && ! $inv->due_date->isToday(); @endphp
                                                <td class="py-2 pr-3 {{ $late ? 'text-red-600 font-medium' : 'text-gray-600' }}">
                                                    @can('receivables.create')
                                                        {{-- Change the due date: saved as soon as a date is picked --}}
                                                        <input type="date" value="{{ optional($inv->due_date)->format('Y-m-d') }}"
                                                               wire:key="due-{{ $inv->id }}-{{ optional($inv->due_date)->format('Ymd') }}"
                                                               wire:change="updateDueDate({{ $inv->id }}, $event.target.value)"
                                                               title="{{ __('Change due date') }}"
                                                               class="w-36 rounded-md border-0 py-1 text-sm shadow-sm ring-1 ring-inset {{ $late ? 'text-red-600 ring-red-300 bg-red-50' : 'text-gray-700 ring-gray-300' }} focus:ring-2 focus:ring-inset focus:ring-brand-500">
                                                        @error('due_date.' . $inv->id) <span class="block text-xs text-red-600">{{ $message }}</span> @enderror
                                                    @else
                                                        {{ optional($inv->due_date)->format('d M Y') ?? '—' }}
                                                    @endcan
                                                </td>
                                                <td class="py-2 pr-3 text-right">{{ number_format($inv->net_total) }}</td>
                                                <td class="py-2 pr-3 text-right">{{ number_format($inv->paid_amount) }}</td>
                                                <td class="py-2 text-right font-semibold text-amber-700">{{ number_format($inv->balance) }}</td>
                                            </tr>
                                        @empty
                                            <tr><td colspan="6" class="py-4 text-center text-gray-500">{{ __('All paid.') }}</td></tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        @can('receivables.create')
                            @if ($openInvoices->isNotEmpty())
                                <form wire:submit.prevent="receive" class="rounded-lg border border-gray-200 bg-gray-50 p-4 grid grid-cols-1 gap-3 sm:grid-cols-2">
                                    <h4 class="sm:col-span-2 text-sm font-semibold text-gray-900">{{ __('Receive payment') }}</h4>
                                    <div>
                                        <label class="block text-xs font-medium text-gray-700">{{ __('Amount') }}</label>
                                        <input type="number" step="0.01" min="0" wire:model="amount" class="mt-1 block w-full rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 focus:ring-2 focus:ring-inset focus:ring-brand-500 sm:text-sm">
                                        @error('amount') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                                    </div>
                                    <div>
                                        <label class="block text-xs font-medium text-gray-700">{{ __('For') }}</label>
                                        <select wire:model.live="invoice_id" class="mt-1 block w-full rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 sm:text-sm">
                                            <option value="">{{ __('Oldest invoices first') }}</option>
                                            @foreach ($openInvoices as $inv)
                                                <option value="{{ $inv->id }}">{{ $inv->invoice_number }} — {{ __('Owes :amount', ['amount' => number_format($inv->balance)]) }}</option>
                                            @endforeach
                                        </select>
@error('invoice_id') <span class="block text-xs text-red-600 mt-1">{{ $message }}</span> @enderror
                                    </div>
                                    <div>
                                        <label class="block text-xs font-medium text-gray-700">{{ __('Paid by') }}</label>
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
                                            <td class="py-2 pr-3 text-gray-900">{{ $p->invoice->invoice_number ?? '' }} <span class="text-gray-500">{{ $p->paymentType->name ?? '' }}</span>
                                                @if ($p->note)<span class="block text-xs text-gray-500">{{ $p->note }}</span>@endif</td>
                                            <td class="py-2 pr-3 text-right font-semibold {{ $p->amount < 0 ? 'text-red-600' : 'text-green-700' }}">{{ number_format($p->amount) }}</td>
                                            <td class="py-2 text-xs text-gray-500">{{ $p->user->name ?? '' }}</td>
                                            <td class="py-2 text-right">
                                                @can('receivables.delete')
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

                    <div class="flex flex-wrap items-center justify-between gap-2 border-t px-6 py-3"
                         x-data="{ busy: false }">
                        <button type="button" :disabled="busy"
                                x-on:click="busy = true; $wire.statementData().then(d => window.CustomerStatement.download(d)).catch(() => alert('Could not make the statement image.')).finally(() => busy = false)"
                                class="inline-flex items-center gap-2 rounded-md bg-slate-800 px-3 py-2 text-sm font-semibold text-white shadow-sm hover:bg-slate-700 disabled:opacity-60">
                            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M10.75 2.75a.75.75 0 00-1.5 0v8.614L6.295 8.235a.75.75 0 10-1.09 1.03l4.25 4.5a.75.75 0 001.09 0l4.25-4.5a.75.75 0 00-1.09-1.03l-2.955 3.129V2.75z"/><path d="M3.5 12.75a.75.75 0 00-1.5 0v2.5A2.75 2.75 0 004.75 18h10.5A2.75 2.75 0 0018 15.25v-2.5a.75.75 0 00-1.5 0v2.5c0 .69-.56 1.25-1.25 1.25H4.75c-.69 0-1.25-.56-1.25-1.25v-2.5z"/></svg>
                            <span x-text="busy ? {{ \Illuminate\Support\Js::from(__('Making image…')) }} : {{ \Illuminate\Support\Js::from(__('Statement (PNG)')) }}"></span>
                        </button>
                        <button type="button" wire:click="close" class="rounded-md bg-white px-3 py-2 text-sm font-semibold text-gray-700 ring-1 ring-inset ring-gray-300 hover:bg-gray-50">{{ __('Close') }}</button>
                    </div>
                </div>
            </div>
        </div>
    @endif
    @include('partials.statement-image-script')
</div>
