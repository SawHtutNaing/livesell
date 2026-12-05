<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ $settings->shop_name_title_one ?: 'Eain Noonar' }}</title>

        <link rel="icon" href="/favicon.ico?v=home" type="image/x-icon">
        @include('partials.pwa')

        @include('partials.fonts')

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="cc-app">
        <main class="flex min-h-screen flex-col items-center justify-center px-4 py-8 sm:py-12">
            <div class="mb-6 flex w-full max-w-md items-center justify-between gap-4">
                <a href="/" class="flex min-w-0 items-center gap-3">
                    <x-application-logo class="h-10 w-10 shrink-0 text-blue-600" />
                    <span class="truncate font-display text-xl font-bold text-gray-900">{{ $settings->shop_name_title_one ?: 'Eain Noonar' }}</span>
                </a>
                @include('partials.locale-switch')
            </div>
            <div class="cc-panel w-full max-w-md p-6 sm:p-8">
                {{ $slot }}
            </div>
        </main>
    </body>
</html>
