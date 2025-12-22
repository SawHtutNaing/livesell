<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            width: 384px; /* 58mm printer = 384px, 80mm = 576px */
            font-family: 'Padauk', 'Myanmar Text', sans-serif;
            background: white;
            padding: 10px;
            font-size: 14px;
            line-height: 1.4;
        }

        .center {
            text-align: center;
        }

        .bold {
            font-weight: bold;
        }

        .header {
            margin-bottom: 15px;
            border-bottom: 2px dashed #000;
            padding-bottom: 10px;
        }

        .store-name {
            font-size: 20px;
            font-weight: bold;
            margin-bottom: 5px;
        }

        .item-row {
            display: flex;
            justify-content: space-between;
            padding: 5px 0;
        }

        .divider {
            border-top: 1px dashed #000;
            margin: 10px 0;
        }

        .total-row {
            display: flex;
            justify-content: space-between;
            padding: 5px 0;
            font-weight: bold;
            font-size: 16px;
        }

        .footer {
            margin-top: 15px;
            border-top: 2px dashed #000;
            padding-top: 10px;
        }
    </style>
    <link href="https://fonts.googleapis.com/css2?family=Padauk:wght@400;700&display=swap" rel="stylesheet">
</head>
<body>
    <div class="header center">
        <div class="store-name">{{ $storeName }}</div>
        <div>{{ $storeAddress }}</div>
        <div>{{ $storePhone }}</div>
        <div style="margin-top: 10px;">{{ $date }}</div>
    </div>

    <div class="center bold" style="margin-bottom: 10px;">ပစ္စည်းစာရင်း</div>

    @foreach($items as $item)
    <div class="item-row">
        <div>{{ $item['name'] }} x{{ $item['qty'] }}</div>
        <div>{{ number_format($item['total']) }} {{ $currency }}</div>
    </div>
    @endforeach

    <div class="divider"></div>

    <div class="item-row">
        <div>စုစုပေါင်း:</div>
        <div>{{ number_format($subtotal) }} {{ $currency }}</div>
    </div>

    @if($tax > 0)
    <div class="item-row">
        <div>အခွန် ({{ $taxRate }}%):</div>
        <div>{{ number_format($tax) }} {{ $currency }}</div>
    </div>
    @endif

    <div class="divider"></div>

    <div class="total-row">
        <div>ပေးရန်:</div>
        <div>{{ number_format($total) }} {{ $currency }}</div>
    </div>

    <div class="footer center">
        <div>{{ $footerText }}</div>
        <div style="margin-top: 10px;">================================</div>
    </div>
</body>
</html>
