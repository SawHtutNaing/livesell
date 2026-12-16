{{-- Installable app (PWA): manifest, icons and service worker --}}
<link rel="manifest" href="/manifest.json?v=motorcycle-v1">
<link rel="icon" href="/icons/motorcycle.svg?v=motorcycle-v1" type="image/svg+xml">
<link rel="alternate icon" href="/favicon.ico?v=motorcycle-v1" type="image/x-icon">
<meta name="theme-color" content="#F9FAFB">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-title" content="Vehicle POS">
<meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
<link rel="apple-touch-icon" href="/icons/apple-touch-icon.png?v=motorcycle-v1">
<script>
    if ('serviceWorker' in navigator) {
        window.addEventListener('load', () => navigator.serviceWorker.register('/sw.js'));
    }
</script>
