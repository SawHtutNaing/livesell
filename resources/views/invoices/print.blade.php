<x-app-layout>
    <x-slot name="header"><h1 class="font-display text-lg font-semibold text-gray-900">{{ __('Print preview') }}</h1></x-slot>

    <div id="invoice-preview" data-invoice-id="{{ $invoice->id }}" data-receipt="{{ json_encode($receipt, JSON_THROW_ON_ERROR) }}" class="mx-auto max-w-4xl space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <a href="{{ route('invoices.list') }}" class="inline-flex min-h-11 items-center gap-2 text-sm text-gray-600 hover:text-brand-700">
                <span aria-hidden="true">←</span> {{ __('Back to invoices') }}
            </a>
            @can('invoices.create')
                <a href="{{ route('invoices.create') }}" class="inline-flex min-h-11 items-center text-sm text-brand-700">+ {{ __('New invoice') }}</a>
            @endcan
        </div>

        <div class="rounded-xl border border-gray-200 bg-white p-4 sm:p-6">
            <p class="mb-1 text-xs uppercase tracking-wider text-brand-700">{{ $invoice->isRefund() ? __('Refund') : __('Invoice') }}</p>
            <h2 class="break-words font-mono text-xl text-gray-900 sm:text-2xl">{{ $invoice->invoice_number }}</h2>
            <p class="mt-2 text-sm leading-relaxed text-gray-500">{{ __('Check the receipt below, then choose Print. You can print it again without saving another invoice.') }}</p>
        </div>
        <div class="sticky top-[80px] z-20 grid grid-cols-2 gap-3 rounded-xl border border-gray-200 bg-white p-3 shadow-sm sm:grid-cols-3">
                <button id="receipt-browser-print" type="button" onclick="browserPrintInvoice()" disabled class="col-span-2 inline-flex min-h-12 items-center justify-center gap-2 sm:col-span-1 rounded-lg bg-brand-500 px-5 py-3 text-sm text-white shadow-sm hover:bg-brand-600 disabled:cursor-wait disabled:opacity-50">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M7 8V3h10v5M7 17H4V9h16v8h-3M7 14h10v7H7zM17 11h.01"/></svg>
                    {{ __('Print') }}
                </button>
                <button id="receipt-bluetooth-print" type="button" onclick="connectAndPrint({{ $invoice->id }})" disabled class="inline-flex min-h-12 items-center justify-center rounded-lg border border-gray-300 bg-white px-4 py-3 text-sm text-gray-700 hover:bg-gray-50 disabled:opacity-50">{{ __('Bluetooth print') }}</button>
                @can('invoices.edit')
                    @unless ($invoice->isRefund())
                    <a href="{{ route('invoices.edit', $invoice) }}" class="inline-flex min-h-12 items-center justify-center rounded-lg border border-gray-300 bg-white px-4 py-3 text-sm text-gray-700 hover:bg-gray-50">{{ __('Edit invoice') }}</a>
                    @endunless
                @endcan
        </div>

        <section aria-label="{{ __('Receipt preview') }}" class="rounded-xl border border-gray-200 bg-gray-100 p-3 sm:p-6">
            <p class="mb-4 text-center text-xs text-gray-500">{{ __('80 mm receipt') }}</p>
            <p id="receipt-preview-status" role="status" class="py-8 text-center text-sm text-gray-600">{{ __('Preparing receipt...') }}</p>
            <div id="receipt-preview-error" role="alert" hidden class="rounded-lg border border-red-200 bg-red-50 p-4 text-center text-sm text-red-800">
                <p>{{ __('The receipt could not be prepared. Reload this page to try again. Your invoice is already saved.') }}</p>
                <button type="button" onclick="window.location.reload()" class="mt-3 min-h-11 rounded-lg bg-white px-4 py-2 text-gray-900 ring-1 ring-red-200">{{ __('Reload preview') }}</button>
            </div>
            <img id="receipt-preview-image" alt="{{ __('Receipt preview') }} — {{ $invoice->invoice_number }}" hidden class="mx-auto h-auto w-full max-w-sm bg-white shadow-md">
            <div class="sr-only">
                <p>{{ $receipt['buyer_name'] }}</p>
                @foreach ($receipt['items'] as $line)
                    <p>{{ $line['name'] }} — {{ $line['qty'] }} {{ $line['unit'] }} × {{ $line['price'] }} = {{ $line['total'] }}</p>
                @endforeach
                <p>{{ __('Total') }}: {{ $receipt['total'] }} {{ $receipt['currency'] }}</p>
            </div>
        </section>
        @include('partials.invoice-print-tools')
    </div>

    @push('scripts')
        @include('partials.invoice-print-script')
    @endpush
</x-app-layout>
