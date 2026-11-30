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

    @include('partials.pwa')

    <!-- Fonts -->
    @include('partials.fonts')

    <!-- Styles & Scripts -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    @stack('styles')
</head>
<body class="font-sans antialiased bg-gray-50">
    <a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-[100] focus:rounded-md focus:bg-white focus:px-4 focus:py-2 focus:shadow-md">{{ __('Skip to content') }}</a>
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

            <header class="h-16 bg-white border-b border-gray-200 flex items-center justify-between gap-4 px-4 md:px-6 sticky top-0 z-30">

                <button
                    @click="$store.sidebar.open = !$store.sidebar.open"
                    type="button" aria-label="{{ __('Toggle navigation') }}" :aria-expanded="$store.sidebar.open.toString()" aria-controls="app-sidebar"
                    class="text-gray-600 focus:outline-none inline-flex items-center justify-center p-2 rounded-md hover:bg-gray-100 transition duration-150 ease-in-out"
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

                <span class="truncate text-sm font-semibold text-gray-900">{{ $settings->shop_name_title_one ?: 'SmartWear' }}</span>


                <!-- Spacer -->
                <div class="flex-grow"></div>

                <!-- Optional: Add quick actions, notifications, esidebartc. here -->
                <div class="flex items-center space-x-4">
                    @include('partials.locale-switch')
                </div>
            </header>

            <!-- Page Header (Optional) -->
            @if (isset($header))
                <div class="border-b border-gray-200 bg-white">
                    <div class="max-w-7xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
                        {{ $header }}
                    </div>
                </div>
            @endif

            <!-- Main Content Area -->
            <main id="main-content" class="cc-content p-4 md:p-6 lg:p-8">
                {{ $slot }}
            </main>
        </div>
    </div>

    {{-- ✅ Livewire scripts --}}
    @livewireScripts

    {{-- Message saved for the next page (e.g. "Invoice saved" after a redirect) --}}
    <div id="flash-swal" hidden data-swal='@json(session('swal'))'></div>

    <script>
        window.swalText = {{ \Illuminate\Support\Js::from([
            'success' => __('Done!'),
            'sure' => __('Are you sure?'),
            'cannotUndo' => __('This cannot be undone.'),
            'yesDelete' => __('Yes, delete it'),
            'cancel' => __('Cancel'),
            'checkForm' => __('Please check the form'),
        ]) }};

        window.showToast = (opts = {}) => {
            const icon = opts.icon || 'success';
            Swal.mixin({
                toast: true,
                position: opts.position || 'top-end',
                showConfirmButton: false,
                timer: opts.timer || (icon === 'error' || icon === 'warning' ? 5000 : 3000),
                timerProgressBar: true,
                didOpen: (toast) => {
                    toast.onmouseenter = Swal.stopTimer;
                    toast.onmouseleave = Swal.resumeTimer;
                }
            }).fire({ icon, title: opts.title || window.swalText.success, text: opts.text || undefined });
        };

        // Toast handed over from the previous page
        document.addEventListener('livewire:navigated', () => {
            const el = document.getElementById('flash-swal');
            if (!el) return;
            try {
                const data = JSON.parse(el.dataset.swal || 'null');
                if (data) window.showToast(data);
            } catch (e) {}
            el.dataset.swal = 'null';
        });

        document.addEventListener('livewire:initialized', () => {
            Livewire.on('swal:message', (event) => window.showToast(event[0] || {}));

            Livewire.on('swal:confirm', (event) => {
                const o = event[0] || {};
                const danger = (o.icon || 'warning') === 'warning';
                Swal.fire({
                    title: o.title || window.swalText.sure,
                    text: o.text || window.swalText.cannotUndo,
                    icon: o.icon || 'warning',
                    showCancelButton: true,
                    reverseButtons: true,
                    focusCancel: danger,
                    confirmButtonColor: o.confirmButtonColor || (danger ? '#ef4444' : '#22c55e'),
                    cancelButtonColor: o.cancelButtonColor || '#6b7280',
                    confirmButtonText: o.confirmButtonText || window.swalText.yesDelete,
                    cancelButtonText: o.cancelButtonText || window.swalText.cancel,
                    // Dangerous actions: the person must type a word (e.g. DELETE) first
                    ...(o.requireText ? {
                        input: 'text',
                        inputLabel: o.inputLabel || o.requireText,
                        inputPlaceholder: o.requireText,
                        inputAttributes: { autocapitalize: 'characters', autocomplete: 'off' },
                        preConfirm: (value) => {
                            if ((value || '').trim().toUpperCase() !== o.requireText) {
                                Swal.showValidationMessage(o.inputLabel || o.requireText);
                                return false;
                            }
                            return true;
                        },
                    } : {}),
                }).then((result) => {
                    if (result.isConfirmed) {
                        Livewire.dispatch(o.onConfirm);
                    }
                });
            });

            // A button was pressed (save, receive, ...) and the form has errors: say so,
            // with the first message, and scroll to the first field in error.
            Livewire.hook('commit', ({ commit, succeed }) => {
                const pressed = (commit.calls || []).some(c => c.method && !c.method.startsWith('$') && !c.method.startsWith('_'));
                if (!pressed) return;
                succeed(({ snapshot }) => {
                    let errors = {};
                    try { errors = (typeof snapshot === 'string' ? JSON.parse(snapshot) : snapshot).memo.errors || {}; } catch (e) {}
                    const first = Object.values(errors).flat()[0];
                    if (!first) return;
                    window.showToast({ icon: 'error', title: window.swalText.checkForm, text: first });
                    setTimeout(() => {
                        const el = document.querySelector('.text-red-600, .text-red-500');
                        if (el && el.offsetParent !== null) el.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    }, 80);
                });
            });
        });
    </script>

    {{-- ✅ Allow pushed scripts --}}
    @stack('scripts')
</body>
</html>
