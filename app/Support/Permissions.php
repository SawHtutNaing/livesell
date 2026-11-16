<?php

namespace App\Support;

use App\Models\Setting;
use App\Models\User;

/**
 * Page permissions for the supervisor and staff roles.
 *
 * Every page has a "list" permission (open the page) and, where it makes sense,
 * create / edit / delete. A permission is written "page.action", e.g. "items.edit",
 * and is checked like any gate: @can('items.edit'), Gate::allows('items.edit').
 *
 * Admins can do everything. Each shop chooses what its supervisors and staff may do
 * (stored on its settings row); a shop that never changed it gets the defaults below.
 */
class Permissions
{
    public const ACTIONS = ['list', 'create', 'edit', 'delete'];

    public const ROLES = ['supervisor', 'staff'];

    private const CRUD = ['list', 'create', 'edit', 'delete'];

    /** @var array<int, array<string, list<string>>> cache per tenant for this request */
    private static array $loaded = [];

    /**
     * key => [label, group, actions, default permissions per role, route to open the page]
     */
    public static function pages(): array
    {
        return [
            'dashboard' => ['label' => 'Dashboard', 'group' => 'General', 'actions' => ['list'], 'default' => ['supervisor' => ['list'], 'staff' => ['list']], 'route' => 'dashboard'],

            'invoices' => ['label' => 'Invoices (create = new invoice & refund)', 'group' => 'Sales', 'actions' => self::CRUD, 'default' => ['staff' => self::CRUD], 'route' => 'invoices.list'],
            'buyers' => ['label' => 'Customers', 'group' => 'Sales', 'actions' => self::CRUD, 'default' => ['supervisor' => self::CRUD], 'route' => 'buyers.index'],
            'payment_types' => ['label' => 'Payment Types', 'group' => 'Sales', 'actions' => self::CRUD, 'default' => ['supervisor' => self::CRUD], 'route' => 'payment-types.index'],
            'deliveries' => ['label' => 'Deliveries', 'group' => 'Sales', 'actions' => self::CRUD, 'default' => ['supervisor' => self::CRUD], 'route' => 'deliveries.index'],
            'townships' => ['label' => 'Townships', 'group' => 'Sales', 'actions' => self::CRUD, 'default' => ['supervisor' => self::CRUD], 'route' => 'townships.index'],
            'invoice_logs' => ['label' => 'Invoice Logs', 'group' => 'Sales', 'actions' => ['list'], 'default' => ['supervisor' => ['list']], 'route' => 'invoice-logs'],
            'receivables' => ['label' => 'Receivables (create = take payment)', 'group' => 'Sales', 'actions' => ['list', 'create', 'delete'], 'default' => ['staff' => ['list', 'create']], 'route' => 'receivables.index'],

            'items' => ['label' => 'Items (incl. stock-in logs)', 'group' => 'Stock', 'actions' => self::CRUD, 'default' => ['supervisor' => self::CRUD], 'route' => 'items'],
            'labels' => ['label' => 'Barcode Stickers (print)', 'group' => 'Stock', 'actions' => ['list'], 'default' => ['supervisor' => ['list'], 'staff' => ['list']], 'route' => 'labels.index'],
            'categories' => ['label' => 'Categories', 'group' => 'Stock', 'actions' => self::CRUD, 'default' => [], 'route' => 'categories.index'],
            'units' => ['label' => 'Units', 'group' => 'Stock', 'actions' => self::CRUD, 'default' => ['supervisor' => self::CRUD], 'route' => 'units'],
            'item_unit_prices' => ['label' => 'Item Unit Prices', 'group' => 'Stock', 'actions' => self::CRUD, 'default' => [], 'route' => 'item-unit-prices.index'],
            'suppliers' => ['label' => 'Suppliers', 'group' => 'Stock', 'actions' => self::CRUD, 'default' => ['supervisor' => self::CRUD], 'route' => 'suppliers.index'],
            'purchases' => ['label' => 'Purchases (stock bought)', 'group' => 'Stock', 'actions' => ['list', 'create', 'delete'], 'default' => ['supervisor' => ['list', 'create']], 'route' => 'purchases.index'],
            'payables' => ['label' => 'Payables (create = pay supplier)', 'group' => 'Money', 'actions' => ['list', 'create', 'delete'], 'default' => [], 'route' => 'payables.index'],

            'expenses' => ['label' => 'Expenses', 'group' => 'Money', 'actions' => self::CRUD, 'default' => [], 'route' => 'expense-groups.list'],

            'shops' => ['label' => 'Shops', 'group' => 'Shop', 'actions' => self::CRUD, 'default' => [], 'route' => 'shops.index'],
            'owners' => ['label' => 'Owners', 'group' => 'Shop', 'actions' => self::CRUD, 'default' => [], 'route' => 'owners.index'],
            'settings' => ['label' => 'Settings', 'group' => 'Shop', 'actions' => ['list', 'edit'], 'default' => ['staff' => ['list', 'edit']], 'route' => 'settings'],

            'top_sell_report' => ['label' => 'Top Sell Report', 'group' => 'Reports', 'actions' => ['list'], 'default' => ['staff' => ['list']], 'route' => 'reports.top-sell'],
            'inventory_report' => ['label' => 'Inventory Report', 'group' => 'Reports', 'actions' => ['list'], 'default' => [], 'route' => 'reports.inventory'],
            'township_report' => ['label' => 'Township Report', 'group' => 'Reports', 'actions' => ['list'], 'default' => [], 'route' => 'reports.townships'],
            'dead_stock_report' => ['label' => 'Dead Stock Report', 'group' => 'Reports', 'actions' => ['list'], 'default' => [], 'route' => 'reports.dead-stock'],
            'refund_report' => ['label' => 'Refund Report', 'group' => 'Reports', 'actions' => ['list'], 'default' => [], 'route' => 'reports.refunds'],
            'profit_loss_report' => ['label' => 'Profit & Loss Report', 'group' => 'Reports', 'actions' => ['list'], 'default' => [], 'route' => 'reports.profit-loss'],
            'expense_report' => ['label' => 'Expenses Report', 'group' => 'Reports', 'actions' => ['list'], 'default' => [], 'route' => 'expense_report'],

            // Only when the super admin switched Telegram on for the shop ('feature')
            'telegram_chats' => ['label' => 'Telegram Chats (create = answer customers)', 'group' => 'Telegram', 'actions' => ['list', 'create'], 'default' => ['supervisor' => ['list', 'create'], 'staff' => ['list', 'create']], 'route' => 'telegram.chats', 'feature' => 'telegram'],
            'telegram_bot' => ['label' => 'Telegram Bot (setup)', 'group' => 'Telegram', 'actions' => ['list', 'edit'], 'default' => [], 'route' => 'telegram.bot', 'feature' => 'telegram'],
        ];
    }

    /**
     * True when the ability is one of ours ("items.edit"), so the gate should ask us.
     */
    public static function isPermission(string $ability): bool
    {
        [$page, $action] = array_pad(explode('.', $ability, 2), 2, null);

        return isset(static::pages()[$page]) && in_array($action, static::pages()[$page]['actions'], true);
    }

    public static function allows(?User $user, string $permission): bool
    {
        if (! $user || ! static::isPermission($permission)) {
            return false;
        }

        // Pages of an extra the shop does not have (Telegram, AI) are closed for everyone, admins too
        [$page] = explode('.', $permission, 2);
        $feature = static::pages()[$page]['feature'] ?? null;
        if ($feature && ! Features::enabled($feature)) {
            return false;
        }

        $role = $user->role->name ?? null;
        if ($role === 'admin') {
            return true;
        }
        if (! in_array($role, static::ROLES, true)) {
            return false;
        }

        [$page] = explode('.', $permission, 2);
        $granted = static::forRole($role);

        // Without "list" the page is closed, so nothing else on it is allowed either
        return in_array($page . '.list', $granted, true) && in_array($permission, $granted, true);
    }

    /**
     * Abort with 403 unless the logged-in user has the permission.
     */
    public static function authorize(string $permission): void
    {
        abort_unless(static::allows(auth()->user(), $permission), 403);
    }

    /**
     * The permissions a role has in the current shop.
     *
     * @return list<string>
     */
    public static function forRole(string $role): array
    {
        $tenantId = (int) Tenancy::id();

        if (! isset(static::$loaded[$tenantId])) {
            $saved = $tenantId ? Setting::query()->value('role_permissions') : null;
            $saved = is_string($saved) ? json_decode($saved, true) : $saved;
            static::$loaded[$tenantId] = is_array($saved) ? $saved : [];
        }

        $saved = static::$loaded[$tenantId][$role] ?? null;

        return is_array($saved) ? static::clean($saved) : static::defaults($role);
    }

    /**
     * @return list<string>
     */
    public static function defaults(string $role): array
    {
        $permissions = [];
        foreach (static::pages() as $page => $config) {
            foreach ($config['default'][$role] ?? [] as $action) {
                $permissions[] = $page . '.' . $action;
            }
        }

        return $permissions;
    }

    /**
     * Keep only known permissions, and drop create/edit/delete of pages without list.
     *
     * @param  array<int, string>  $permissions
     * @return list<string>
     */
    public static function clean(array $permissions): array
    {
        $permissions = array_values(array_unique(array_filter($permissions, fn ($p) => is_string($p) && static::isPermission($p))));

        return array_values(array_filter($permissions, function ($p) use ($permissions) {
            [$page] = explode('.', $p, 2);

            return in_array($page . '.list', $permissions, true);
        }));
    }

    /**
     * Save the permissions of every role for the current shop.
     *
     * @param  array<string, array<int, string>>  $byRole
     */
    public static function save(array $byRole): void
    {
        $data = [];
        foreach (static::ROLES as $role) {
            $data[$role] = static::clean($byRole[$role] ?? []);
        }

        Setting::firstOrCreate([])->update(['role_permissions' => $data]);
        static::flush();
    }

    public static function reset(): void
    {
        Setting::firstOrCreate([])->update(['role_permissions' => null]);
        static::flush();
    }

    public static function flush(): void
    {
        static::$loaded = [];
    }

    /**
     * Where to send a user who may not open the dashboard: the first page they can open.
     */
    public static function homeRoute(?User $user): ?string
    {
        foreach (static::pages() as $page => $config) {
            if (static::allows($user, $page . '.list')) {
                return $config['route'];
            }
        }

        return null;
    }
}
