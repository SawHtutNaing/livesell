<?php

use App\Livewire\Actions\Logout;
use Livewire\Volt\Component;

new class extends Component
{
    /**
     * Log the current user out of the application.
     */
    public function logout(Logout $logout): void
    {
        $logout();

        $this->redirect('/', navigate: true);
    }
}; ?>

<!-- Overlay (mobile only) -->
<div x-data="{}" x-init="
    if (!$store.sidebar) {
        Alpine.store('sidebar', {
            open: window.innerWidth >= 768
        });
    }
">
    <div
    x-show="$store.sidebar.open && window.innerWidth < 768"
    @click="$store.sidebar.open = false"
    class="fixed inset-0 bg-black bg-opacity-50 z-40 md:hidden"
    style="display: none;"
    x-transition:enter="transition-opacity ease-linear duration-300"
    x-transition:enter-start="opacity-0"
    x-transition:enter-end="opacity-100"
    x-transition:leave="transition-opacity ease-linear duration-300"
    x-transition:leave-start="opacity-100"
    x-transition:leave-end="opacity-0"
></div>

<!-- Sidebar -->
<aside
    id="app-sidebar" x-cloak class="fixed top-0 left-0 z-50 flex h-screen flex-col bg-white border-r border-gray-200 transition-all duration-300 ease-in-out"
    :class="{
        'w-64': $store.sidebar.open,
        'w-20': !$store.sidebar.open && window.innerWidth >= 768,
        '-translate-x-full md:translate-x-0': !$store.sidebar.open && window.innerWidth < 768,
        'translate-x-0': $store.sidebar.open
    }"
>
    <!-- Logo -->
    <div class="h-16 flex shrink-0 items-center justify-center border-b border-gray-200 px-4">
        <a href="{{ route('dashboard') }}" wire:navigate class="flex items-center justify-center gap-3 w-full">
            <x-application-logo
                class="h-9 w-9 shrink-0 text-gray-900 transition-all duration-300"
                x-show="$store.sidebar.open"
            />
            <span x-show="$store.sidebar.open" class="truncate font-display text-base font-bold text-gray-900">Auto Suzie Myat</span>
            <x-application-logo
                class="h-9 w-9 shrink-0 text-gray-900 transition-all duration-300"
                x-show="!$store.sidebar.open"
                style="display: none;"
            />
        </a>
    </div>

    <!-- Navigation -->
    <nav aria-label="{{ __('Main navigation') }}" class="flex-1 space-y-1 overflow-y-auto p-3">
        @can('invoices.create')
        <a href="{{ route('invoices.create') }}" wire:navigate aria-label="{{ __('Create Sale') }}" title="{{ __('Create Sale') }}" class="mb-3 flex items-center justify-center rounded-lg bg-indigo-600 px-3 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">
            <svg class="h-5 w-5 shrink-0" :class="{'mr-2': $store.sidebar.open}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" d="M12 5v14M5 12h14"/></svg>
            <span x-show="$store.sidebar.open">{{ __('Create Sale') }}</span>
        </a>
        @endcan

        @can('manage-tenants')
        <x-nav-link :href="route('tenants.index')" :active="request()->routeIs('tenants.*')" wire:navigate class="flex items-center px-3 py-2">
            <svg class="h-5 w-5 flex-shrink-0 transition-all duration-300" :class="{'mr-3': $store.sidebar.open}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M3 21h18"></path>
                <path d="M5 21V7l7-4 7 4v14"></path>
                <path d="M9 21v-6h6v6"></path>
            </svg>
            <span x-show="$store.sidebar.open" class="whitespace-nowrap transition-all duration-300">{{ __('Shop Accounts') }}</span>
        </x-nav-link>
        <x-nav-link :href="route('ai-settings')" :active="request()->routeIs('ai-settings')" wire:navigate class="flex items-center px-3 py-2">
            <svg class="h-5 w-5 flex-shrink-0 transition-all duration-300" :class="{'mr-3': $store.sidebar.open}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <rect x="4" y="8" width="16" height="12" rx="2"></rect><path d="M12 8V4M8 4h8"></path><circle cx="9" cy="14" r="1"></circle><circle cx="15" cy="14" r="1"></circle>
            </svg>
            <span x-show="$store.sidebar.open" class="whitespace-nowrap transition-all duration-300">{{ __('AI Settings') }}</span>
        </x-nav-link>

        @endcan

        {{-- The shop's own order and shown links: Settings → Sidebar Menu --}}
        @foreach (\App\Support\Menu::visibleItems() as $menuItem)
        <x-nav-link :href="route($menuItem['route'])" :active="request()->routeIs($menuItem['active'])" wire:navigate class="flex items-center px-3 py-2">
            <svg class="h-5 w-5 flex-shrink-0 transition-all duration-300" :class="{'mr-3': $store.sidebar.open}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                {!! $menuItem['icon'] !!}
            </svg>
            <span x-show="$store.sidebar.open" class="whitespace-nowrap transition-all duration-300">{{ __($menuItem['label']) }}</span>
            @if ($badge = \App\Support\Menu::badge($menuItem))
                <span class="ml-auto rounded-full bg-red-600 px-1.5 py-0.5 text-[11px] font-bold leading-none text-white">{{ $badge }}</span>
            @endif
        </x-nav-link>

        @endforeach

    </nav>

    <!-- User Section at Bottom -->
    <div class="shrink-0 border-t border-gray-200 bg-white">
        <div class="p-3">
            <div x-data="{ open: false }" @click.away="open = false" class="relative">
                <button @click="open = !open" class="flex items-center w-full px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-100 rounded-md transition duration-150 ease-in-out">
                    <svg class="h-5 w-5 flex-shrink-0 transition-all duration-300" :class="{'mr-3': $store.sidebar.open}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                        <circle cx="12" cy="7" r="4"></circle>
                    </svg>
                    <div x-show="$store.sidebar.open" class="flex items-center justify-between w-full">
                        <span x-data="{{ json_encode(['name' => auth()->user()->name]) }}" x-text="name" x-on:profile-updated.window="name = $event.detail.name" class="truncate"></span>
                        <svg class="ml-2 h-4 w-4 flex-shrink-0" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
                            <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                        </svg>
                    </div>
                </button>

                <!-- Dropdown Menu -->
                <div x-show="open"
                     x-transition:enter="transition ease-out duration-200"
                     x-transition:enter-start="opacity-0 scale-95"
                     x-transition:enter-end="opacity-100 scale-100"
                     x-transition:leave="transition ease-in duration-75"
                     x-transition:leave-start="opacity-100 scale-100"
                     x-transition:leave-end="opacity-0 scale-95"
                     class="absolute bottom-full left-0 mb-2 w-48 rounded-md shadow-lg z-50"
                     style="display: none;"
                     @click="open = false">
                    <div class="rounded-md ring-1 ring-black ring-opacity-5 py-1 bg-white">
                        <div class="px-4 py-2 text-xs text-gray-500 border-b">
                            {{ auth()->user()->email }}
                        </div>
                        <a href="{{ route('profile') }}" wire:navigate class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">
                            {{ __('Profile') }}
                        </a>
                        <button wire:click="logout" class="w-full text-left block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">
                            {{ __('Log Out') }}
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <footer x-show="$store.sidebar.open" class="shrink-0 border-t border-gray-100 bg-gray-50 px-3 py-2 text-center text-[10px] leading-4 text-gray-500">
        <span class="block">developed by <span class="font-medium text-gray-600">innovasoftware house</span></span>
        <a href="tel:09664988136" class="inline-block rounded px-1 text-gray-600 hover:text-indigo-600 focus:outline-none focus:ring-2 focus:ring-indigo-500">09664988136</a>
    </footer>
</aside>

</div>
