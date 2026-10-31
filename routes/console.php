<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Create the platform owner account that manages shop accounts (tenants).
// Usage: php artisan app:make-super-admin you@example.com --name="Your Name"
Artisan::command('app:make-super-admin {email} {--name=Super Admin}', function (string $email) {
    $password = $this->secret('Password (min 8 characters)');

    if (strlen((string) $password) < 8) {
        $this->error('Password must be at least 8 characters.');
        return 1;
    }

    $user = \App\Models\User::where('email', $email)->first() ?? new \App\Models\User();

    if ($user->exists && $user->tenant_id
        && ! $this->confirm("{$email} belongs to a shop. Making it super admin removes it from that shop. Continue?")) {
        return 1;
    }

    $user->forceFill([
        'name' => $user->name ?? $this->option('name'),
        'email' => $email,
        'password' => \Illuminate\Support\Facades\Hash::make($password),
        'role_id' => $user->role_id ?? \App\Models\Role::where('name', 'admin')->value('id'),
        'tenant_id' => null,
        'is_super_admin' => true,
        'email_verified_at' => $user->email_verified_at ?? now(),
    ])->save();

    $this->info("{$email} is now the super admin.");
})->purpose('Create or promote the super admin who manages shop accounts');

// Fill an existing shop account with demo data (for showing the software to customers).
// Usage: php artisan app:demo-data 3
Artisan::command('app:demo-data {tenant : Tenant (shop account) ID}', function (int $tenant) {
    $shop = \App\Models\Tenant::find($tenant);
    if (! $shop) {
        $this->error("No shop account with ID {$tenant}.");
        return 1;
    }

    $admin = $shop->users()->whereHas('role', fn ($q) => $q->where('name', 'admin'))->oldest()->first();
    if (! $admin) {
        $this->error("{$shop->name} has no admin user.");
        return 1;
    }

    $hasItems = \App\Support\Tenancy::runAs($shop->id, fn () => \App\Models\Item::exists());
    if ($hasItems) {
        $this->error("{$shop->name} already has items. Demo data is only added to an empty shop.");
        return 1;
    }

    \App\Support\DemoShopData::seed($shop, $admin);
    $this->info("Demo data added to {$shop->name}.");
})->purpose('Fill a shop account with sample items, customers, invoices and expenses');

// One-off: correct stock for sales made before stock was counted in pieces
// (1 ဒါဇင် used to take only 1 piece off). Shows the changes first; add --apply to save them.
// Usage: php artisan app:fix-unit-stock 1 --before="2026-11-01 09:00"          (check)
//        php artisan app:fix-unit-stock 1 --before="2026-11-01 09:00" --apply  (save)
Artisan::command('app:fix-unit-stock {tenant : Tenant (shop account) ID} {--before= : Only invoice lines saved before this time (when the new version went live)} {--apply : Save the changes}', function (int $tenant) {
    $shop = \App\Models\Tenant::find($tenant);
    if (! $shop) {
        $this->error("No shop account with ID {$tenant}.");
        return 1;
    }
    if (! $this->option('before')) {
        $this->error('Give --before="YYYY-MM-DD HH:MM": the time the new version went live. Sales after it are already counted in pieces.');
        return 1;
    }

    $before = \Illuminate\Support\Carbon::parse($this->option('before'));
    $plan = \App\Support\UnitStockRepair::plan($shop->id, $before);

    if ($plan->isEmpty()) {
        $this->info("{$shop->name}: nothing to fix.");
        return 0;
    }

    $this->table(['Code', 'Item', 'Stock now', 'Change', 'Stock after'], $plan->map(fn ($r) => [
        $r->code, $r->name, $r->stock, ($r->change > 0 ? '+' : '') . $r->change, max(0, $r->after),
    ]));

    if (! $this->option('apply')) {
        $this->warn('Nothing saved. Check the list, then run again with --apply.');
        return 0;
    }

    $admin = $shop->users()->whereHas('role', fn ($q) => $q->where('name', 'admin'))->oldest()->value('id');
    \App\Support\UnitStockRepair::apply($shop->id, $before, $admin);
    $this->info("{$shop->name}: stock corrected for {$plan->count()} item(s). Each change is in the item's Log.");
})->purpose('Correct stock for old sales made in multi-piece units (ဒါဇင်)');
