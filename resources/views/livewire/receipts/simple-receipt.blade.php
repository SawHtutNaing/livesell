<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <style>
        body {
            width: 384px;
            font-family: 'Padauk', sans-serif;
            background: white;
            padding: 15px;
            font-size: 16px;
            line-height: 1.6;
            color: #000;
        }
        .center { text-align: center; }
        .bold { font-weight: bold; font-size: 18px; }
        .line { border-top: 2px dashed #000; margin: 10px 0; }
        .row { display: flex; justify-content: space-between; margin: 5px 0; }
        .total { font-size: 20px; font-weight: bold; margin-top: 10px; }
    </style>
</head>
<body>
    <div class="center bold">{{ $storeName }}</div>
    <div class="center">{{ $storeAddress }}</div>
    <div class="center">{{ $storePhone }}</div>
    <div class="center">{{ $date }}</div>
    <div class="line"></div>

    @foreach($items as $item)
    <div class="row">
        <span>{{ $item['name'] }} x{{ $item['qty'] }}</span>
        <span>{{ number_format($item['total']) }}</span>
    </div>
    @endforeach

    <div class="line"></div>
    <div class="row total">
        <span>စုစုပေါင်း:</span>
        <span>{{ number_format($total) }} {{ $currency }}</span>
    </div>
    <div class="line"></div>
    <div class="center">{{ $footerText }}</div>
</body>
</html>
