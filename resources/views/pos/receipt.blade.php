<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <title>{{ $invoice->invoice_number }}</title>
    @vite(['resources/js/app.js'])
    <style>
        @page { size: 80mm auto; margin: 0; }
        * { box-sizing: border-box; }
        body { margin: 0; font-family: 'Pyidaungsu', 'Padauk', Arial, sans-serif; font-size: 12px; color: #000; }
        .r { width: 72mm; margin: 0 auto; padding: 4mm 0 6mm; }
        .c { text-align: center; }
        .shop { font-size: 17px; font-weight: 800; }
        .muted { font-size: 11px; }
        hr { border: 0; border-top: 1px dashed #000; margin: 6px 0; }
        table { width: 100%; border-collapse: collapse; }
        td { vertical-align: top; padding: 2px 0; }
        .n { text-align: right; white-space: nowrap; }
        .title { font-weight: 700; }
        .tot td { font-size: 15px; font-weight: 800; padding-top: 4px; }
        svg { width: 100%; height: 46px; }
    </style>
</head>
<body>
@php $cur = $settings->currency ?: 'Ks'; @endphp
<div class="r">
    <div class="c">
        <div class="shop">{{ $settings->shop_name_title_one ?: config('app.name') }}</div>
        @if ($settings->shop_name_title_two)<div class="muted">{{ $settings->shop_name_title_two }}</div>@endif
        @if ($settings->phone_number)<div class="muted">{{ __('Tel') }}: {{ $settings->phone_number }}</div>@endif
    </div>
    <hr>
    <table class="muted">
        <tr><td>{{ __('Receipt') }}</td><td class="n">{{ $invoice->invoice_number }}</td></tr>
        <tr><td>{{ __('Date') }}</td><td class="n">{{ $invoice->created_at->format('d M Y, h:i A') }}</td></tr>
        <tr><td>{{ __('Cashier') }}</td><td class="n">{{ $invoice->seller->name ?? '' }}</td></tr>
        @if ($invoice->buyer_phone && $invoice->buyer_phone !== '-')
            <tr><td>{{ __('Customer') }}</td><td class="n">{{ $invoice->buyer_name }} · {{ $invoice->buyer_phone }}</td></tr>
        @endif
    </table>
    <hr>
    <table>
        @foreach ($invoice->items as $line)
            <tr><td colspan="2" class="title">{{ $line->item->name ?? '—' }}</td></tr>
            <tr>
                <td class="muted">{{ $line->quantity }} × {{ number_format($line->each_price) }}</td>
                <td class="n">{{ number_format($line->quantity * $line->each_price) }}</td>
            </tr>
        @endforeach
    </table>
    <hr>
    <table>
        <tr><td>{{ __('Subtotal') }}</td><td class="n">{{ number_format($invoice->total_price) }}</td></tr>
        @if ((float) $invoice->discount > 0)
            <tr><td>{{ __('Discount') }}</td><td class="n">− {{ number_format($invoice->discount) }}</td></tr>
        @endif
        <tr class="tot"><td>{{ __('Total') }}</td><td class="n">{{ number_format($invoice->net_total) }} {{ $cur }}</td></tr>
        <tr><td>{{ __('Paid') }}@if ($invoice->paymentType) ({{ $invoice->paymentType->name }})@endif</td><td class="n">{{ number_format($invoice->paid_amount) }}</td></tr>
        @if ($invoice->balance() > 0)
            <tr><td><b>{{ __('Balance') }}</b></td><td class="n"><b>{{ number_format($invoice->balance()) }}</b></td></tr>
        @endif
    </table>
    <hr>
    <svg id="receipt-barcode"></svg>
    <div class="c muted">{{ $settings->thank_you_text ?: __('Thank you! Happy reading.') }}</div>
</div>
<script type="module">
    const go = () => {
        try {
            window.JsBarcode('#receipt-barcode', @js($invoice->invoice_number), { format: 'CODE128', height: 40, width: 1.6, margin: 0, fontSize: 12 });
        } catch (e) {}
        @if ($autoPrint)
            setTimeout(() => window.print(), 250);
        @endif
    };
    document.fonts.ready.then(go);
</script>
</body>
</html>
