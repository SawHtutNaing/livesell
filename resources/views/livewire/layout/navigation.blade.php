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
    class="fixed top-0 left-0 z-50 h-screen bg-white border-r border-gray-200 transition-all duration-300 ease-in-out"
    :class="{
        'w-64': $store.sidebar.open,
        'w-20': !$store.sidebar.open && window.innerWidth >= 768,
        '-translate-x-full md:translate-x-0': !$store.sidebar.open && window.innerWidth < 768,
        'translate-x-0': $store.sidebar.open
    }"
>
    <!-- Logo -->
    <div class="h-16 flex items-center justify-center border-b px-4">
        <a href="{{ route('dashboard') }}" wire:navigate class="flex items-center justify-center w-full">
            @if ($settings->logo)
                <img src="{{ Storage::url($settings->logo) }}" alt="{{ $settings->shop_name_title_one ?? 'Cloud POS' }}" class="h-9 w-auto object-contain transition-all duration-300" x-show="$store.sidebar.open" />
            @else
                <x-application-logo
                    class="h-9 w-auto fill-current text-gray-800 transition-all duration-300"
                    x-show="$store.sidebar.open"
                />
            @endif
            <svg
                class="h-8 w-auto text-gray-800 transition-all duration-300"
                x-show="!$store.sidebar.open"
                style="display: none;"
                fill="none"
                stroke="currentColor"
                viewBox="0 0 24 24"
            >
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path>
            </svg>
        </a>
    </div>

    <!-- Navigation -->
    <nav class="mt-4 px-3 space-y-1 overflow-y-auto pb-4" style="max-height: calc(100vh - 5rem);">
        @can('manage-tenants')
        <x-nav-link :href="route('tenants.index')" :active="request()->routeIs('tenants.*')" wire:navigate class="flex items-center px-3 py-2">
            <svg class="h-5 w-5 flex-shrink-0 transition-all duration-300" :class="{'mr-3': $store.sidebar.open}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M3 21h18"></path>
                <path d="M5 21V7l7-4 7 4v14"></path>
                <path d="M9 21v-6h6v6"></path>
            </svg>
            <span x-show="$store.sidebar.open" class="whitespace-nowrap transition-all duration-300">{{ __('Shop Accounts') }}</span>
        </x-nav-link>
        @elsecan('dashboard.list')
        <x-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')" wire:navigate class="flex items-center px-3 py-2">
            <svg class="h-5 w-5 flex-shrink-0 transition-all duration-300" :class="{'mr-3': $store.sidebar.open}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
                <polyline points="9 22 9 12 15 12 15 22"></polyline>
            </svg>
            <span x-show="$store.sidebar.open" class="whitespace-nowrap transition-all duration-300">{{ __('Dashboard') }}</span>
        </x-nav-link>
        @endcan
    <br/>

        @can('units.list')
        <x-nav-link :href="route('units')" :active="request()->routeIs('units')" wire:navigate class="flex items-center px-3 py-2">
            <svg class="h-5 w-5 flex-shrink-0 transition-all duration-300" :class="{'mr-3': $store.sidebar.open}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect>
                <path d="M3 9h18"></path>
                <path d="M9 21V9"></path>
            </svg>
            <span x-show="$store.sidebar.open" class="whitespace-nowrap transition-all duration-300">{{ __('Units') }}</span>
        </x-nav-link>
    <br/>
        @endcan

        @can('items.list')
        <x-nav-link :href="route('items')" :active="request()->routeIs('items')" wire:navigate class="flex items-center px-3 py-2">
            <svg class="h-5 w-5 flex-shrink-0 transition-all duration-300" :class="{'mr-3': $store.sidebar.open}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"></path>
                <polyline points="3.27 6.96 12 12.01 20.73 6.96"></polyline>
                <line x1="12" y1="22.08" x2="12" y2="12"></line>
            </svg>
            <span x-show="$store.sidebar.open" class="whitespace-nowrap transition-all duration-300">{{ __('Items') }}</span>
        </x-nav-link>
    <br/>
        @endcan

        @can('labels.list')
        <x-nav-link :href="route('labels.index')" :active="request()->routeIs('labels.index')" wire:navigate class="flex items-center px-3 py-2">
            <svg class="h-5 w-5 flex-shrink-0 transition-all duration-300" :class="{'mr-3': $store.sidebar.open}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M4 6v12M7 6v12M10 6v12M14 6v12M17 6v12M20 6v12"></path>
            </svg>
            <span x-show="$store.sidebar.open" class="whitespace-nowrap transition-all duration-300">{{ __('Barcode Stickers') }}</span>
        </x-nav-link>
    <br/>
        @endcan

          @can('categories.list')
        <x-nav-link :href="route('categories.index')" :active="request()->routeIs('categories.index')" wire:navigate class="flex items-center px-3 py-2">
            <svg class="h-5 w-5 flex-shrink-0 transition-all duration-300" :class="{'mr-3': $store.sidebar.open}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
    <path d="M20.59 13.41 11 22.98a2 2 0 0 1-2.83 0L2 16.83a2 2 0 0 1 0-2.83L11.59 4.4a2 2 0 0 1 1.41-.58H20a2 2 0 0 1 2 2v6.59a2 2 0 0 1-.58 1.41z"></path>
    <line x1="7" y1="7.01" x2="7.01" y2="7"></line>
</svg>
            <span x-show="$store.sidebar.open" class="whitespace-nowrap transition-all duration-300">{{ __('Categories') }}</span>
        </x-nav-link>
    <br/>
        @endcan


        @can('item_unit_prices.list')
        <x-nav-link :href="route('item-unit-prices.index')" :active="request()->routeIs('item-unit-prices.index')" wire:navigate class="flex items-center px-3 py-2">
            <svg class="h-5 w-5 flex-shrink-0 transition-all duration-300" :class="{'mr-3': $store.sidebar.open}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
    <path d="M20.59 13.41 11 22.98a2 2 0 0 1-2.83 0L2 16.83a2 2 0 0 1 0-2.83L11.59 4.4a2 2 0 0 1 1.41-.58H20a2 2 0 0 1 2 2v6.59a2 2 0 0 1-.58 1.41z"></path>
    <line x1="7" y1="7.01" x2="7.01" y2="7"></line>
</svg>
            <span x-show="$store.sidebar.open" class="whitespace-nowrap transition-all duration-300">{{ __('Item Unit Prices') }}</span>
        </x-nav-link>
    <br/>
        @endcan




        @can('invoices.list')
        <x-nav-link :href="route('invoices.list')" :active="request()->routeIs('invoices.list')" wire:navigate class="flex items-center px-3 py-2">
            <svg class="h-5 w-5 flex-shrink-0 transition-all duration-300" :class="{'mr-3': $store.sidebar.open}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                <polyline points="14 2 14 8 20 8"></polyline>
                <line x1="16" y1="13" x2="8" y2="13"></line>
                <line x1="16" y1="17" x2="8" y2="17"></line>
                <polyline points="10 9 9 9 8 9"></polyline>
            </svg>
            <span x-show="$store.sidebar.open" class="whitespace-nowrap transition-all duration-300">{{ __('Invoices') }}</span>
        </x-nav-link>
    <br/>
        @endcan

        @can('receivables.list')
        <x-nav-link :href="route('receivables.index')" :active="request()->routeIs('receivables.*')" wire:navigate class="flex items-center px-3 py-2">
            <svg class="h-5 w-5 flex-shrink-0 transition-all duration-300" :class="{'mr-3': $store.sidebar.open}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M12 1v22"></path><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"></path><path d="M19 15l2 2 3-4"></path>
            </svg>
            <span x-show="$store.sidebar.open" class="whitespace-nowrap transition-all duration-300">{{ __('Receivables') }}</span>
        </x-nav-link>
    <br/>
        @endcan

        @can('purchases.list')
        <x-nav-link :href="route('purchases.index')" :active="request()->routeIs('purchases.*')" wire:navigate class="flex items-center px-3 py-2">
            <svg class="h-5 w-5 flex-shrink-0 transition-all duration-300" :class="{'mr-3': $store.sidebar.open}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <circle cx="9" cy="21" r="1"></circle><circle cx="20" cy="21" r="1"></circle><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path>
            </svg>
            <span x-show="$store.sidebar.open" class="whitespace-nowrap transition-all duration-300">{{ __('Purchases') }}</span>
        </x-nav-link>
    <br/>
        @endcan

        @can('suppliers.list')
        <x-nav-link :href="route('suppliers.index')" :active="request()->routeIs('suppliers.*')" wire:navigate class="flex items-center px-3 py-2">
            <svg class="h-5 w-5 flex-shrink-0 transition-all duration-300" :class="{'mr-3': $store.sidebar.open}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <rect x="1" y="3" width="15" height="13"></rect><polygon points="16 8 20 8 23 11 23 16 16 16 16 8"></polygon><circle cx="5.5" cy="18.5" r="2.5"></circle><circle cx="18.5" cy="18.5" r="2.5"></circle>
            </svg>
            <span x-show="$store.sidebar.open" class="whitespace-nowrap transition-all duration-300">{{ __('Suppliers') }}</span>
        </x-nav-link>
    <br/>
        @endcan

        @can('payables.list')
        <x-nav-link :href="route('payables.index')" :active="request()->routeIs('payables.*')" wire:navigate class="flex items-center px-3 py-2">
            <svg class="h-5 w-5 flex-shrink-0 transition-all duration-300" :class="{'mr-3': $store.sidebar.open}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <rect x="2" y="5" width="20" height="14" rx="2"></rect><path d="M2 10h20"></path><path d="M6 15h4"></path>
            </svg>
            <span x-show="$store.sidebar.open" class="whitespace-nowrap transition-all duration-300">{{ __('Payables') }}</span>
        </x-nav-link>
    <br/>
        @endcan

        @can('expenses.list')
        <x-nav-link :href="route('expense-groups.list')" :active="request()->routeIs('expense-groups.list')" wire:navigate class="flex items-center px-3 py-2">
            <svg class="h-5 w-5 flex-shrink-0 transition-all duration-300" :class="{'mr-3': $store.sidebar.open}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <line x1="12" y1="1" x2="12" y2="23"></line>
                <path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"></path>
            </svg>
            <span x-show="$store.sidebar.open" class="whitespace-nowrap transition-all duration-300">{{ __('Expenses') }}</span>
        </x-nav-link>
        @endcan

        @can('expense_report.list')

        <x-nav-link :href="route('expense_report')" :active="request()->routeIs('expense_report')" wire:navigate class="flex items-center px-3 py-2">
           <svg class="h-5 w-5 flex-shrink-0 transition-all duration-300" :class="{'mr-3': $store.sidebar.open}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
    <rect x="3" y="12" width="4" height="9"></rect>
    <rect x="10" y="7" width="4" height="14"></rect>
    <rect x="17" y="3" width="4" height="18"></rect>
    <line x1="2" y1="21" x2="22" y2="21"></line>
</svg>
            <span x-show="$store.sidebar.open" class="whitespace-nowrap transition-all duration-300">{{ __('Expenses Report') }}</span>
        </x-nav-link>

    <br/>
        @endcan


        @can('top_sell_report.list')
        <x-nav-link :href="route('reports.top-sell')" :active="request()->routeIs('reports.top-sell')" wire:navigate class="flex items-center px-3 py-2">
            <svg class="h-5 w-5 flex-shrink-0 transition-all duration-300" :class="{'mr-3': $store.sidebar.open}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <polyline points="22 12 18 12 15 21 9 3 6 12 2 12"></polyline>
            </svg>
            <span x-show="$store.sidebar.open" class="whitespace-nowrap transition-all duration-300">{{ __('Top Sell Report') }}</span>
        </x-nav-link>
    <br/>
        @endcan



        @can('inventory_report.list')
        <x-nav-link :href="route('reports.inventory')" :active="request()->routeIs('reports.inventory')" wire:navigate class="flex items-center px-3 py-2">
            <svg class="h-5 w-5 flex-shrink-0 transition-all duration-300" :class="{'mr-3': $store.sidebar.open}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M9 11l3 3L22 4"></path>
                <path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"></path>
            </svg>
            <span x-show="$store.sidebar.open" class="whitespace-nowrap transition-all duration-300">{{ __('Inventory Report') }}</span>
        </x-nav-link>
    <br/>
        @endcan



        {{-- <x-nav-link :href="route('reports.profit-loss')" :active="request()->routeIs('reports.profit-loss')" wire:navigate class="flex items-center px-3 py-2">
            <svg class="h-5 w-5 flex-shrink-0 transition-all duration-300" :class="{'mr-3': $store.sidebar.open}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <line x1="12" y1="1" x2="12" y2="23"></line>
                <path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"></path>
            </svg>
            <span x-show="$store.sidebar.open" class="whitespace-nowrap transition-all duration-300">{{ __('Profit Report') }}</span>
        </x-nav-link> --}}
    {{-- <br/> --}}

        @can('township_report.list')
        <x-nav-link :href="route('reports.townships')" :active="request()->routeIs('reports.townships')" wire:navigate class="flex items-center px-3 py-2">
            <svg class="h-5 w-5 flex-shrink-0 transition-all duration-300" :class="{'mr-3': $store.sidebar.open}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M12 2L2 7l10 5 10-5-10-5zM2 17l10 5 10-5M2 12l10 5 10-5"></path>
            </svg>
            <span x-show="$store.sidebar.open" class="whitespace-nowrap transition-all duration-300">{{ __('Township Report') }}</span>
        </x-nav-link>
    <br/>
        @endcan

        @can('dead_stock_report.list')
        <x-nav-link :href="route('reports.dead-stock')" :active="request()->routeIs('reports.dead-stock')" wire:navigate class="flex items-center px-3 py-2">
            <svg class="h-5 w-5 flex-shrink-0 transition-all duration-300" :class="{'mr-3': $store.sidebar.open}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M21 8l-9-5-9 5v8l9 5 9-5V8z"></path>
                <path d="M12 12v4M12 8h.01"></path>
            </svg>
            <span x-show="$store.sidebar.open" class="whitespace-nowrap transition-all duration-300">{{ __('Dead Stock Report') }}</span>
        </x-nav-link>
    <br/>
        @endcan

        @can('refund_report.list')

        <x-nav-link :href="route('reports.refunds')" :active="request()->routeIs('reports.refunds')" wire:navigate class="flex items-center px-3 py-2">
            <svg class="h-5 w-5 flex-shrink-0 transition-all duration-300" :class="{'mr-3': $store.sidebar.open}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M3 10h10a5 5 0 0 1 5 5v2"></path>
                <path d="M3 10l5-5M3 10l5 5"></path>
            </svg>
            <span x-show="$store.sidebar.open" class="whitespace-nowrap transition-all duration-300">{{ __('Refund Report') }}</span>
        </x-nav-link>
    <br/>
        @endcan

        @can('manage-users')
        <x-nav-link :href="route('users.index')" :active="request()->routeIs('users.index')" wire:navigate class="flex items-center px-3 py-2">
            <svg class="h-5 w-5 flex-shrink-0 transition-all duration-300" :class="{'mr-3': $store.sidebar.open}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                <circle cx="9" cy="7" r="4"></circle>
                <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
            </svg>
            <span x-show="$store.sidebar.open" class="whitespace-nowrap transition-all duration-300">{{ __('Users') }}</span>
        </x-nav-link>
    <br/>
        <x-nav-link :href="route('permissions.index')" :active="request()->routeIs('permissions.index')" wire:navigate class="flex items-center px-3 py-2">
            <svg class="h-5 w-5 flex-shrink-0 transition-all duration-300" :class="{'mr-3': $store.sidebar.open}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
            </svg>
            <span x-show="$store.sidebar.open" class="whitespace-nowrap transition-all duration-300">{{ __('Permissions') }}</span>
        </x-nav-link>
    <br/>
        @endcan

        @can('owners.list')
        <x-nav-link :href="route('owners.index')" :active="request()->routeIs('owners.index')" wire:navigate class="flex items-center px-3 py-2">
            <svg class="h-5 w-5 flex-shrink-0 transition-all duration-300" :class="{'mr-3': $store.sidebar.open}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M12 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm0 2c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z"></path>
            </svg>
            <span x-show="$store.sidebar.open" class="whitespace-nowrap transition-all duration-300">{{ __('Owners') }}</span>
        </x-nav-link>
    <br/>
        @endcan

        @can('shops.list')
        <x-nav-link :href="route('shops.index')" :active="request()->routeIs('shops.index')" wire:navigate class="flex items-center px-3 py-2">
            <svg class="h-5 w-5 flex-shrink-0 transition-all duration-300" :class="{'mr-3': $store.sidebar.open}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M12 2L2 7l10 5 10-5-10-5zM2 17l10 5 10-5M2 12l10 5 10-5"></path>
            </svg>
            <span x-show="$store.sidebar.open" class="whitespace-nowrap transition-all duration-300">{{ __('Shops') }}</span>
        </x-nav-link>
    <br/>
        @endcan

        @can('townships.list')
        <x-nav-link :href="route('townships.index')" :active="request()->routeIs('townships.index')" wire:navigate class="flex items-center px-3 py-2">
            <svg class="h-5 w-5 flex-shrink-0 transition-all duration-300" :class="{'mr-3': $store.sidebar.open}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
                <polyline points="9 22 9 12 15 12 15 22"></polyline>
            </svg>
            <span x-show="$store.sidebar.open" class="whitespace-nowrap transition-all duration-300">{{ __('Townships') }}</span>
        </x-nav-link>
    <br/>
        @endcan
        @can('payment_types.list')
        <x-nav-link :href="route('payment-types.index')" :active="request()->routeIs('payment-types.index')" wire:navigate class="flex items-center px-3 py-2">
            <svg class="h-5 w-5 flex-shrink-0 transition-all duration-300" :class="{'mr-3': $store.sidebar.open}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <rect x="2" y="5" width="20" height="14" rx="2"></rect>
                <line x1="2" y1="10" x2="22" y2="10"></line>
            </svg>
            <span x-show="$store.sidebar.open" class="whitespace-nowrap transition-all duration-300">{{ __('Payment Types') }}</span>
        </x-nav-link>
    <br/>
        @endcan

        @can('buyers.list')
        <x-nav-link :href="route('buyers.index')" :active="request()->routeIs('buyers.index')" wire:navigate class="flex items-center px-3 py-2">
            <svg class="h-5 w-5 flex-shrink-0 transition-all duration-300" :class="{'mr-3': $store.sidebar.open}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                <circle cx="9" cy="7" r="4"></circle>
                <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
            </svg>
            <span x-show="$store.sidebar.open" class="whitespace-nowrap transition-all duration-300">{{ __('Customers') }}</span>
        </x-nav-link>
    <br/>
        @endcan


        @can('settings.list')
        <x-nav-link :href="route('settings')" :active="request()->routeIs('settings')" wire:navigate class="flex items-center px-3 py-2">
            <svg class="h-5 w-5 flex-shrink-0 transition-all duration-300" :class="{'mr-3': $store.sidebar.open}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <circle cx="12" cy="12" r="3"></circle>
                <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0-.33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"></path>
            </svg>
            <span x-show="$store.sidebar.open" class="whitespace-nowrap transition-all duration-300">{{ __('Settings') }}</span>
        </x-nav-link>
    <br/>
        @endcan

        @can('deliveries.list')
        <x-nav-link :href="route('deliveries.index')" :active="request()->routeIs('deliveries.index')" wire:navigate class="flex items-center px-3 py-2">
            <svg class="h-5 w-5 flex-shrink-0 transition-all duration-300" :class="{'mr-3': $store.sidebar.open}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <rect x="1" y="3" width="15" height="13"></rect>
                <polygon points="16 8 20 8 23 11 23 16 16 16 16 8"></polygon>
                <circle cx="5.5" cy="18.5" r="2.5"></circle>
                <circle cx="18.5" cy="18.5" r="2.5"></circle>
            </svg>
            <span x-show="$store.sidebar.open" class="whitespace-nowrap transition-all duration-300">{{ __('Deliveries') }}</span>
        </x-nav-link>
    <br/>
        @endcan

        @can('invoice_logs.list')
        <x-nav-link :href="route('invoice-logs')" :active="request()->routeIs('invoice-logs')" wire:navigate class="flex items-center px-3 py-2">
            <svg class="h-5 w-5 flex-shrink-0 transition-all duration-300" :class="{'mr-3': $store.sidebar.open}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                <polyline points="14 2 14 8 20 8"></polyline>
                <line x1="16" y1="13" x2="8" y2="13"></line>
                <line x1="16" y1="17" x2="8" y2="17"></line>
                <polyline points="10 9 9 9 8 9"></polyline>
            </svg>
            <span x-show="$store.sidebar.open" class="whitespace-nowrap transition-all duration-300">{{ __('Invoice Logs') }}</span>
        </x-nav-link>
    <br/>
        @endcan

    <!-- User Section at Bottom -->
    <div class="absolute bottom-0 left-0 right-0 border-t border-gray-200 bg-white">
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
</aside>

</div>
