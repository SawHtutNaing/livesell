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

<div x-data="{}" @keydown.escape.window="if (!desktop && $store.sidebar.open) { $store.sidebar.open = false; document.getElementById('sidebar-toggle')?.focus(); }">
    <button type="button" x-cloak x-show="$store.sidebar.open && !desktop" x-transition.opacity
            @click="$store.sidebar.open = false; document.getElementById('sidebar-toggle')?.focus()"
            aria-label="{{ __('Close navigation') }}" tabindex="-1"
            class="fixed inset-0 z-40 bg-gray-900/40 backdrop-blur-sm md:hidden"></button>
    <aside id="app-sidebar" aria-label="{{ __('Main navigation') }}"
           :inert="!desktop && !$store.sidebar.open"
           x-trap.inert="!desktop && $store.sidebar.open"
           class="cc-sidebar fixed inset-y-0 left-0 z-50 flex w-64 flex-col border-r border-gray-200 bg-white transition-[width,transform] duration-200"
           :class="{ 'md:w-64': $store.sidebar.open, 'md:w-20': !$store.sidebar.open, '-translate-x-full md:translate-x-0': !$store.sidebar.open }">
        <div class="flex h-[72px] shrink-0 items-center border-b border-gray-100 px-5">
            <a href="{{ route('dashboard') }}" wire:navigate aria-label="{{ __('Dashboard') }}" class="flex min-w-0 items-center gap-3">
                @if ($settings->logo)
                    <img src="{{ Storage::url($settings->logo) }}" alt="{{ $settings->shop_name_title_one ?: 'Eain Noonar' }}" class="h-9 w-9 shrink-0 object-contain">
                @else
                    <x-application-logo class="h-9 w-9 shrink-0 text-blue-600" />
                @endif
                <span x-show="$store.sidebar.open" class="truncate font-display text-[17px] font-bold text-gray-900">{{ $settings->shop_name_title_one ?: 'Eain Noonar' }}</span>
            </a>
        </div>
        <nav id="sidebar-navigation" class="min-h-0 flex-1 space-y-1 overflow-y-auto px-3 py-5"
             @click="if (!desktop && $event.target.closest('a')) $store.sidebar.open = false">
            @can('manage-tenants')
                <x-nav-link :href="route('tenants.index')" :active="request()->routeIs('tenants.*')" wire:navigate
                            :title="__('Shop Accounts')" :aria-label="__('Shop Accounts')">
                    <svg class="h-5 w-5 shrink-0" :class="{ 'mr-3': $store.sidebar.open }" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path d="M3 21h18M5 21V7l7-4 7 4v14M9 21v-6h6v6"/></svg>
                    <span x-show="$store.sidebar.open" class="truncate">{{ __('Shop Accounts') }}</span>
                </x-nav-link>
            @endcan
            @foreach (\App\Support\Menu::visibleItems() as $menuItem)
                <x-nav-link :href="route($menuItem['route'])" :active="request()->routeIs($menuItem['active'])" wire:navigate
                            :title="__($menuItem['label'])" :aria-label="__($menuItem['label'])">
                    <svg class="h-5 w-5 shrink-0" :class="{ 'mr-3': $store.sidebar.open }" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $menuItem['icon'] !!}</svg>
                    <span x-show="$store.sidebar.open" class="truncate">{{ __($menuItem['label']) }}</span>
                </x-nav-link>
            @endforeach
        </nav>
        <div class="shrink-0 border-t border-gray-200 p-3" x-data="{ accountOpen: false }" @click.outside="accountOpen = false" @keydown.escape.stop="accountOpen = false">
            <div class="relative">
                <button type="button" @click="accountOpen = !accountOpen" :aria-expanded="accountOpen.toString()" aria-controls="account-menu"
                        aria-label="{{ __('Account') }}" class="flex min-h-12 w-full items-center gap-3 rounded-lg px-2 py-2 text-left hover:bg-gray-50">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-blue-50 text-sm font-semibold text-blue-700" aria-hidden="true">{{ mb_substr(auth()->user()->name, 0, 1) }}</span>
                    <span x-show="$store.sidebar.open" class="min-w-0 flex-1">
                        <span x-data="{{ json_encode(['name' => auth()->user()->name]) }}" x-text="name" @profile-updated.window="name = $event.detail.name" class="block truncate text-sm font-semibold text-gray-900"></span>
                        <span class="block truncate text-xs text-gray-500">{{ auth()->user()->username }}</span>
                    </span>
                    <svg x-show="$store.sidebar.open" class="h-4 w-4 shrink-0 text-gray-400" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M5.293 7.293a1 1 0 0 1 1.414 0L10 10.586l3.293-3.293a1 1 0 0 1 1.414 1.414l-4 4a1 1 0 0 1-1.414 0l-4-4a1 1 0 0 1 0-1.414Z" clip-rule="evenodd"/></svg>
                </button>
                <div id="account-menu" x-cloak x-show="accountOpen" x-transition.origin.bottom.left
                     class="absolute bottom-full left-0 mb-2 w-56 rounded-xl border border-gray-200 bg-white p-1 shadow-lg">
                    <a href="{{ route('profile') }}" wire:navigate class="block rounded-lg px-3 py-2 text-sm text-gray-700 hover:bg-gray-50">{{ __('Profile') }}</a>
                    <button type="button" wire:click="logout" class="block w-full rounded-lg px-3 py-2 text-left text-sm text-red-600 hover:bg-red-50">{{ __('Log Out') }}</button>
                </div>
            </div>
        </div>
    </aside>
</div>
