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
    <link rel="icon" href="/favicon.ico?v=polo" type="image/x-icon">
    @endif

    @include('partials.pwa')

    @include('partials.fonts')

    <!-- Styles & Scripts -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    @stack('styles')
</head>
<body class="cc-app">
    <a href="#main-content" class="cc-skip-link sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-[100] focus:rounded-lg focus:bg-white focus:px-4 focus:py-2 focus:text-blue-700">{{ __('Skip to content') }}</a>
    <div
        x-data="{ desktop: window.innerWidth >= 768 }"
        x-init="if (!$store.sidebar) Alpine.store('sidebar', { open: desktop })"
        @resize.window.debounce.150ms="const next = window.innerWidth >= 768; if (next !== desktop) { desktop = next; $store.sidebar.open = next; }"
        x-effect="document.body.classList.toggle('overflow-hidden', !desktop && $store.sidebar.open)"
        class="min-h-screen"
    >
        <livewire:layout.navigation />
        <div class="cc-main min-h-screen min-w-0 transition-[margin] duration-200"
             :class="{ 'md:ml-64': $store.sidebar.open, 'md:ml-20': !$store.sidebar.open }">
            <header class="cc-topbar sticky top-0 z-30 flex min-h-[72px] items-center gap-3 border-b border-gray-200 bg-white px-4 py-3 sm:px-6 lg:px-8">
                <button id="sidebar-toggle" type="button" class="cc-icon-button" aria-controls="app-sidebar"
                        aria-label="{{ __('Toggle navigation') }}" :aria-expanded="$store.sidebar.open.toString()"
                        @click="$store.sidebar.open = !$store.sidebar.open; if (!desktop && $store.sidebar.open) $nextTick(() => document.querySelector('#sidebar-navigation a')?.focus())">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true">
                        <rect x="3" y="4" width="18" height="16" rx="3"/><path d="M9 4v16m4-10h4m-4 4h4"/>
                    </svg>
                </button>
                <div class="cc-page-heading min-w-0 flex-1">
                    @if (isset($header))
                        {{ $header }}
                    @else
                        <p class="truncate font-display text-lg font-semibold text-gray-900">{{ $settings->shop_name_title_one ?: 'Eain Noonar' }}</p>
                    @endif
                </div>
                <a href="{{ route('guide') }}" class="cc-icon-button w-auto min-w-10 shrink-0 gap-2 px-2 sm:px-3" aria-label="{{ __('User Guide') }}" title="{{ __('User Guide') }}">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path d="M12 6c-3-2-6-2-9-1v15c3-1 6-1 9 1 3-2 6-2 9-1V5c-3-1-6-1-9 1ZM12 6v15M6 9h3M6 12h3m6-3h3m-3 3h3" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    <span class="hidden text-sm font-medium sm:inline">{{ __('User Guide') }}</span>
                </a>
                @include('partials.locale-switch')
            </header>
            <main id="main-content" tabindex="-1" class="cc-workspace mx-auto w-full max-w-[1600px] min-w-0 p-4 outline-none sm:p-6 lg:p-8">
                @if (auth()->check() && ! auth()->user()->pin_set_at && ! request()->routeIs('profile'))
                    <div class="mb-5 rounded-lg border border-amber-200 bg-amber-50 p-4 text-sm leading-relaxed text-amber-900"><a href="{{ route('profile') }}" class="font-semibold underline">{{ __('Set your username and PIN before signing out.') }}</a></div>
                @endif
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
