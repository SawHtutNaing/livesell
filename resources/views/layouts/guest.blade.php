<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>Auto Suzie Myat</title>

        @include('partials.pwa')

        <!-- Fonts -->
        @include('partials.fonts')

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="cc-auth font-sans text-gray-900 antialiased">
        <div class="min-h-screen flex flex-col sm:justify-center items-center pt-6 sm:pt-0 bg-gray-50">
            <div class="w-full sm:max-w-md flex justify-end px-6 sm:px-0">
                @include('partials.locale-switch')
            </div>
            <div class="mt-6 flex flex-col items-center gap-2">
                <x-application-logo :full="true" class="h-auto w-64 max-w-full" />
                <span class="font-display text-xl font-bold text-gray-900">Auto Suzie Myat</span>
            </div>

            <div class="w-full sm:max-w-md mt-6 px-6 py-8 bg-white border border-gray-200 shadow-sm overflow-hidden sm:rounded-lg">
                {{ $slot }}
            </div>
        </div>
    </body>
</html>
