{{-- Installable app (PWA): manifest, icons and service worker --}}
<link rel="manifest" href="/manifest.json?v=invoice-v2">
@unless (isset($settings) && $settings->logo)
<link rel="icon" href="/icons/invoice.svg?v=invoice-v2" type="image/svg+xml">
<link rel="alternate icon" href="/favicon.ico?v=invoice-v2" type="image/x-icon">
@endunless
<meta name="theme-color" content="#F9FAFB">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-title" content="SmartWear">
<meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
<link rel="apple-touch-icon" href="/icons/apple-touch-icon.png?v=invoice-v2">
<script>
    if ('serviceWorker' in navigator) {
        window.addEventListener('load', () => navigator.serviceWorker.register('/sw.js'));
    }
</script>
