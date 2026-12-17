{{-- Installable app (PWA): manifest, icons and service worker --}}
<link rel="manifest" href="/manifest.json?v=auto-suzie-myat-v1">
<link rel="icon" href="/icons/favicon-32.png?v=auto-suzie-myat-v1" type="image/png" sizes="32x32">
<link rel="icon" href="/icons/favicon-16.png?v=auto-suzie-myat-v1" type="image/png" sizes="16x16">
<link rel="alternate icon" href="/favicon.ico?v=auto-suzie-myat-v1" type="image/x-icon">
<meta name="theme-color" content="#F6E5ED">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-title" content="Auto Suzie Myat">
<meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
<link rel="apple-touch-icon" href="/icons/apple-touch-icon.png?v=auto-suzie-myat-v1">
<script>
    if ('serviceWorker' in navigator) {
        window.addEventListener('load', () => navigator.serviceWorker.register('/sw.js?v=auto-suzie-myat-v1'));
    }
</script>
