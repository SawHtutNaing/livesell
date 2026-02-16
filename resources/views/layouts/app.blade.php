<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $settings->shop_name_title_one ?? 'Cloud POS' }}</title>

    @if ($settings->logo)
    <link rel="icon" href="{{ Storage::url($settings->logo) }}" type="image/png">
    @else
    <link rel="icon" href="/favicon.ico" type="image/x-icon">
    @endif

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

    <!-- Styles & Scripts -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    {{-- SweetAlert2 CDN --}}
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    @stack('styles')
</head>
<body class="font-sans antialiased bg-gray-100">
    <div
        x-data="{ sidebarOpen: window.innerWidth >= 768 }"
        x-init="
            Alpine.store('sidebar', { open: window.innerWidth >= 768 });
            window.addEventListener('resize', () => {
                if (window.innerWidth >= 768) {
                    Alpine.store('sidebar', { open: true });
                }
            });
        "
        class="min-h-screen"
    >
        <!-- Sidebar Navigation -->
        <livewire:layout.navigation />

        <!-- Main Content -->
        <div
            class="transition-all duration-300 ease-in-out min-h-screen"
            :class="{
                'ml-64': $store.sidebar.open && window.innerWidth >= 768,
                'ml-20': !$store.sidebar.open && window.innerWidth >= 768,
                'ml-0': window.innerWidth < 768
            }"
        >

            <header class="h-16 bg-white border-b flex items-center justify-between px-4 md:px-6 sticky top-0 z-30">

                <button
                    @click="$store.sidebar.open = !$store.sidebar.open"
                    class="text-gray-600 focus:outline-none inline-flex items-center justify-center p-2 rounded-md hover:text-gray-900 hover:bg-gray-100 transition duration-150 ease-in-out"
                >
                    <svg class="h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                        <path
                            :class="{'hidden': $store.sidebar.open, 'inline-flex': !$store.sidebar.open }"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            stroke-width="2"
                            d="M4 6h16M4 12h16M4 18h16"
                        />
                        <path
                            :class="{'hidden': !$store.sidebar.open, 'inline-flex': $store.sidebar.open }"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            stroke-width="2"
                            d="M6 18L18 6M6 6l12 12"
                        />
                    </svg>
                </button>

                <!-- Logo (visible on mobile when sidebar is closed) -->


                <!-- Spacer -->
                <div class="flex-grow"></div>

                <!-- Optional: Add quick actions, notifications, esidebartc. here -->
                <div class="flex items-center space-x-4">
                    <!-- You can add additional header items here -->
                </div>
            </header>

            <!-- Page Header (Optional) -->
            @if (isset($header))
                <div class="bg-white shadow">
                    <div class="max-w-7xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
                        {{ $header }}
                    </div>
                </div>
            @endif

            <!-- Main Content Area -->
            <main class="p-4 md:p-6">
                {{ $slot }}
            </main>
        </div>
    </div>

    {{-- ✅ Livewire scripts --}}
    @livewireScripts

    {{-- SweetAlert2 JS --}}
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        document.addEventListener('livewire:initialized', () => {
            Livewire.on('swal:message', (event) => {
                const Toast = Swal.mixin({
                    toast: true,
                    position: event[0].position || 'top-end',
                    showConfirmButton: false,
                    timer: event[0].timer || 3000,
                    timerProgressBar: true,
                    didOpen: (toast) => {
                        toast.onmouseenter = Swal.stopTimer;
                        toast.onmouseleave = Swal.resumeTimer;
                    }
                });
                Toast.fire({
                    icon: event[0].icon || 'success',
                    title: event[0].title || 'Success!'
                });
            });

            Livewire.on('swal:confirm', (event) => {
                Swal.fire({
                    title: event[0].title || 'Are you sure?',
                    text: event[0].text || "You won't be able to revert this!",
                    icon: event[0].icon || 'warning',
                    showCancelButton: true,
                    confirmButtonColor: event[0].confirmButtonColor || '#3085d6',
                    cancelButtonColor: event[0].cancelButtonColor || '#d33',
                    confirmButtonText: event[0].confirmButtonText || 'Yes, delete it!'
                }).then((result) => {
                    if (result.isConfirmed) {
                        Livewire.dispatch(event[0].onConfirm);
                    }
                })
            });
        });
    </script>

    {{-- ✅ Allow pushed scripts --}}
    @stack('scripts')
</body>
</html>
