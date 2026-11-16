<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;

/**
 * The sidebar menu. Each shop (tenant) can reorder the links and hide the ones it does not use
 * (Settings → Sidebar Menu); the order and hidden links are saved in settings.sidebar_menu.
 * Permissions still decide who sees a link: hiding only removes it from the sidebar,
 * the page itself keeps working for whoever is allowed to open it.
 */
class Menu
{
    /**
     * Every link in its default order: key => label, route, active pattern, permission,
     * hidden by default, icon (SVG inner markup).
     */
    public const ITEMS = [
        'dashboard' => ['label' => 'Dashboard', 'route' => 'dashboard', 'active' => 'dashboard', 'can' => 'dashboard.list', 'hidden' => false,
            'icon' => '<path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path> <polyline points="9 22 9 12 15 12 15 22"></polyline>'],
        'units' => ['label' => 'Units', 'route' => 'units', 'active' => 'units', 'can' => 'units.list', 'hidden' => false,
            'icon' => '<rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect> <path d="M3 9h18"></path> <path d="M9 21V9"></path>'],
        'items' => ['label' => 'Items', 'route' => 'items', 'active' => 'items', 'can' => 'items.list', 'hidden' => false,
            'icon' => '<path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"></path> <polyline points="3.27 6.96 12 12.01 20.73 6.96"></polyline> <line x1="12" y1="22.08" x2="12" y2="12"></line>'],
        'labels.index' => ['label' => 'Barcode Stickers', 'route' => 'labels.index', 'active' => 'labels.index', 'can' => 'labels.list', 'hidden' => false,
            'icon' => '<path d="M4 6v12M7 6v12M10 6v12M14 6v12M17 6v12M20 6v12"></path>'],
        'categories.index' => ['label' => 'Categories', 'route' => 'categories.index', 'active' => 'categories.index', 'can' => 'categories.list', 'hidden' => false,
            'icon' => '<path d="M20.59 13.41 11 22.98a2 2 0 0 1-2.83 0L2 16.83a2 2 0 0 1 0-2.83L11.59 4.4a2 2 0 0 1 1.41-.58H20a2 2 0 0 1 2 2v6.59a2 2 0 0 1-.58 1.41z"></path> <line x1="7" y1="7.01" x2="7.01" y2="7"></line>'],
        'telegram.chats' => ['label' => 'Telegram Chats', 'route' => 'telegram.chats', 'active' => 'telegram.chats', 'can' => 'telegram_chats.list', 'hidden' => false, 'badge' => 'telegram_unread',
            'icon' => '<path d="M21.5 4.5 2.8 11.7c-.9.4-.9 1.6.1 1.9l4.6 1.4 1.8 5.6c.3.8 1.3 1 1.9.4l2.6-2.5 4.8 3.5c.7.5 1.7.1 1.9-.7l3.2-15.2c.2-1.1-.8-2-1.9-1.6z"></path><path d="M7.5 15 18 7.5"></path>'],
        'telegram.bot' => ['label' => 'Telegram Bot', 'route' => 'telegram.bot', 'active' => 'telegram.bot', 'can' => 'telegram_bot.list', 'hidden' => false,
            'icon' => '<rect x="4" y="8" width="16" height="12" rx="2"></rect><path d="M12 8V4M8 4h8"></path><circle cx="9" cy="14" r="1"></circle><circle cx="15" cy="14" r="1"></circle>'],
        'invoices.list' => ['label' => 'Invoices', 'route' => 'invoices.list', 'active' => 'invoices.list', 'can' => 'invoices.list', 'hidden' => false,
            'icon' => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path> <polyline points="14 2 14 8 20 8"></polyline> <line x1="16" y1="13" x2="8" y2="13"></line> <line x1="16" y1="17" x2="8" y2="17"></line> <polyline points="10 9 9 9 8 9"></polyline>'],
        'receivables.index' => ['label' => 'Receivables', 'route' => 'receivables.index', 'active' => 'receivables.*', 'can' => 'receivables.list', 'hidden' => false,
            'icon' => '<path d="M12 1v22"></path><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"></path><path d="M19 15l2 2 3-4"></path>'],
        'purchases.index' => ['label' => 'Purchases', 'route' => 'purchases.index', 'active' => 'purchases.*', 'can' => 'purchases.list', 'hidden' => false,
            'icon' => '<circle cx="9" cy="21" r="1"></circle><circle cx="20" cy="21" r="1"></circle><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path>'],
        'suppliers.index' => ['label' => 'Suppliers', 'route' => 'suppliers.index', 'active' => 'suppliers.*', 'can' => 'suppliers.list', 'hidden' => false,
            'icon' => '<rect x="1" y="3" width="15" height="13"></rect><polygon points="16 8 20 8 23 11 23 16 16 16 16 8"></polygon><circle cx="5.5" cy="18.5" r="2.5"></circle><circle cx="18.5" cy="18.5" r="2.5"></circle>'],
        'payables.index' => ['label' => 'Payables', 'route' => 'payables.index', 'active' => 'payables.*', 'can' => 'payables.list', 'hidden' => false,
            'icon' => '<rect x="2" y="5" width="20" height="14" rx="2"></rect><path d="M2 10h20"></path><path d="M6 15h4"></path>'],
        'expense-groups.list' => ['label' => 'Expenses', 'route' => 'expense-groups.list', 'active' => 'expense-groups.list', 'can' => 'expenses.list', 'hidden' => false,
            'icon' => '<line x1="12" y1="1" x2="12" y2="23"></line> <path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"></path>'],
        'expense_report' => ['label' => 'Expenses Report', 'route' => 'expense_report', 'active' => 'expense_report', 'can' => 'expense_report.list', 'hidden' => false,
            'icon' => '<rect x="3" y="12" width="4" height="9"></rect> <rect x="10" y="7" width="4" height="14"></rect> <rect x="17" y="3" width="4" height="18"></rect> <line x1="2" y1="21" x2="22" y2="21"></line>'],
        'reports.top-sell' => ['label' => 'Top Sell Report', 'route' => 'reports.top-sell', 'active' => 'reports.top-sell', 'can' => 'top_sell_report.list', 'hidden' => false,
            'icon' => '<polyline points="22 12 18 12 15 21 9 3 6 12 2 12"></polyline>'],
        'reports.inventory' => ['label' => 'Inventory Report', 'route' => 'reports.inventory', 'active' => 'reports.inventory', 'can' => 'inventory_report.list', 'hidden' => false,
            'icon' => '<path d="M9 11l3 3L22 4"></path> <path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"></path>'],
        'reports.profit-loss' => ['label' => 'Profit Report', 'route' => 'reports.profit-loss', 'active' => 'reports.profit-loss', 'can' => 'profit_loss_report.list', 'hidden' => true,
            'icon' => '<line x1="12" y1="1" x2="12" y2="23"></line> <path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"></path>'],
        'reports.townships' => ['label' => 'Township Report', 'route' => 'reports.townships', 'active' => 'reports.townships', 'can' => 'township_report.list', 'hidden' => false,
            'icon' => '<path d="M12 2L2 7l10 5 10-5-10-5zM2 17l10 5 10-5M2 12l10 5 10-5"></path>'],
        'reports.dead-stock' => ['label' => 'Dead Stock Report', 'route' => 'reports.dead-stock', 'active' => 'reports.dead-stock', 'can' => 'dead_stock_report.list', 'hidden' => false,
            'icon' => '<path d="M21 8l-9-5-9 5v8l9 5 9-5V8z"></path> <path d="M12 12v4M12 8h.01"></path>'],
        'reports.refunds' => ['label' => 'Refund Report', 'route' => 'reports.refunds', 'active' => 'reports.refunds', 'can' => 'refund_report.list', 'hidden' => false,
            'icon' => '<path d="M3 10h10a5 5 0 0 1 5 5v2"></path> <path d="M3 10l5-5M3 10l5 5"></path>'],
        'users.index' => ['label' => 'Users', 'route' => 'users.index', 'active' => 'users.index', 'can' => 'manage-users', 'hidden' => false,
            'icon' => '<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path> <circle cx="9" cy="7" r="4"></circle> <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path> <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>'],
        'permissions.index' => ['label' => 'Permissions', 'route' => 'permissions.index', 'active' => 'permissions.index', 'can' => 'manage-users', 'hidden' => false,
            'icon' => '<rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect> <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>'],
        'owners.index' => ['label' => 'Owners', 'route' => 'owners.index', 'active' => 'owners.index', 'can' => 'owners.list', 'hidden' => false,
            'icon' => '<path d="M12 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm0 2c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z"></path>'],
        'shops.index' => ['label' => 'Shops', 'route' => 'shops.index', 'active' => 'shops.index', 'can' => 'shops.list', 'hidden' => false,
            'icon' => '<path d="M12 2L2 7l10 5 10-5-10-5zM2 17l10 5 10-5M2 12l10 5 10-5"></path>'],
        'townships.index' => ['label' => 'Townships', 'route' => 'townships.index', 'active' => 'townships.index', 'can' => 'townships.list', 'hidden' => false,
            'icon' => '<path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path> <polyline points="9 22 9 12 15 12 15 22"></polyline>'],
        'payment-types.index' => ['label' => 'Payment Types', 'route' => 'payment-types.index', 'active' => 'payment-types.index', 'can' => 'payment_types.list', 'hidden' => false,
            'icon' => '<rect x="2" y="5" width="20" height="14" rx="2"></rect> <line x1="2" y1="10" x2="22" y2="10"></line>'],
        'buyers.index' => ['label' => 'Customers', 'route' => 'buyers.index', 'active' => 'buyers.index', 'can' => 'buyers.list', 'hidden' => false,
            'icon' => '<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path> <circle cx="9" cy="7" r="4"></circle> <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path> <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>'],
        'settings' => ['label' => 'Settings', 'route' => 'settings', 'active' => 'settings', 'can' => 'settings.list', 'hidden' => false,
            'icon' => '<circle cx="12" cy="12" r="3"></circle> <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0-.33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"></path>'],
        'menu.edit' => ['label' => 'Sidebar Menu', 'route' => 'menu.edit', 'active' => 'menu.edit', 'can' => 'settings.edit', 'hidden' => false,
            'icon' => '<rect x="3" y="4" width="18" height="4" rx="1"></rect><rect x="3" y="10" width="18" height="4" rx="1"></rect><rect x="3" y="16" width="18" height="4" rx="1"></rect>'],
        'deliveries.index' => ['label' => 'Deliveries', 'route' => 'deliveries.index', 'active' => 'deliveries.index', 'can' => 'deliveries.list', 'hidden' => false,
            'icon' => '<rect x="1" y="3" width="15" height="13"></rect> <polygon points="16 8 20 8 23 11 23 16 16 16 16 8"></polygon> <circle cx="5.5" cy="18.5" r="2.5"></circle> <circle cx="18.5" cy="18.5" r="2.5"></circle>'],
        'invoice-logs' => ['label' => 'Invoice Logs', 'route' => 'invoice-logs', 'active' => 'invoice-logs', 'can' => 'invoice_logs.list', 'hidden' => false,
            'icon' => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path> <polyline points="14 2 14 8 20 8"></polyline> <line x1="16" y1="13" x2="8" y2="13"></line> <line x1="16" y1="17" x2="8" y2="17"></line> <polyline points="10 9 9 9 8 9"></polyline>'],
    ];

    /**
     * The shop's layout: every known link once, in the saved order, with links added in
     * later versions appended at the end.
     *
     * @return array<int, array{key: string, visible: bool}>
     */
    public static function layout(?Setting $settings = null): array
    {
        $settings ??= Setting::query()->first();
        $saved = is_array($settings?->sidebar_menu) ? $settings->sidebar_menu : [];

        $layout = [];
        foreach ($saved as $row) {
            $key = $row['key'] ?? null;
            if (is_string($key) && isset(self::ITEMS[$key]) && ! isset($layout[$key])) {
                $layout[$key] = ['key' => $key, 'visible' => (bool) ($row['visible'] ?? true)];
            }
        }
        foreach (self::ITEMS as $key => $item) {
            $layout[$key] ??= ['key' => $key, 'visible' => ! $item['hidden']];
        }

        return array_values($layout);
    }

    /**
     * Clean a layout sent from the menu editor: known keys only, each once, missing ones appended.
     *
     * @param  array<int, array{key?: mixed, visible?: mixed}>  $rows
     * @return array<int, array{key: string, visible: bool}>
     */
    public static function normalize(array $rows): array
    {
        $clean = [];
        foreach ($rows as $row) {
            $key = is_array($row) ? ($row['key'] ?? null) : null;
            if (is_string($key) && isset(self::ITEMS[$key]) && ! isset($clean[$key])) {
                $clean[$key] = ['key' => $key, 'visible' => filter_var($row['visible'] ?? true, FILTER_VALIDATE_BOOLEAN)];
            }
        }
        foreach (self::ITEMS as $key => $item) {
            $clean[$key] ??= ['key' => $key, 'visible' => ! $item['hidden']];
        }

        return array_values($clean);
    }

    /**
     * Links to show in the sidebar for the signed-in user, in the shop's order.
     *
     * @return array<int, array{label: string, route: string, active: string, can: string, icon: string}>
     */
    public static function visibleItems(): array
    {
        $user = auth()->user();
        if (! $user || $user->isSuperAdmin()) {
            return [];
        }

        $items = [];
        foreach (static::layout() as $row) {
            $item = self::ITEMS[$row['key']];
            if ($row['visible'] && Route::has($item['route']) && Gate::allows($item['can'])) {
                $items[] = $item;
            }
        }

        return $items;
    }

    /** False for a link of an extra (Telegram, AI) the shop does not have. */
    public static function featureOn(string $key): bool
    {
        [$page] = explode('.', self::ITEMS[$key]['can'] ?? '', 2);
        $feature = Permissions::pages()[$page]['feature'] ?? null;

        return ! $feature || Features::enabled($feature);
    }

    /** A number to show next to a link (e.g. unread Telegram chats), or null. */
    public static function badge(array $item): ?int
    {
        if (($item['badge'] ?? null) === 'telegram_unread') {
            $n = \App\Models\TelegramCustomer::where('unread_count', '>', 0)->count();

            return $n ?: null;
        }

        return null;
    }
}
