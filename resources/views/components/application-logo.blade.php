@props(['full' => false])
<img src="{{ asset($full ? 'branding/auto-suzie-myat-logo.webp' : 'icons/icon-192.png') }}?v=auto-suzie-myat-v1" alt="Auto Suzie Myat" {{ $attributes->class(['object-contain']) }}>
