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


// Book shop: create the shop, its admin login and (unless --no-books) the starting catalogue.
// Usage: php artisan app:bookshop-setup --name="My Book Shop" --email=admin@example.com --phone=09xxxxxxxxx
Artisan::command('app:bookshop-setup {--name=Book Shop} {--email=} {--phone=} {--admin-name=Admin} {--no-books}', function () {
    $email = $this->option('email') ?: $this->ask('Admin email');
    if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $this->error('Give a valid email with --email.');
        return 1;
    }
    if (\App\Models\User::where('email', $email)->exists()) {
        $this->error("{$email} is already used.");
        return 1;
    }
    $password = $this->secret('Admin password (min 8 characters)');
    if (strlen((string) $password) < 8) {
        $this->error('Password must be at least 8 characters.');
        return 1;
    }

    foreach (['admin', 'supervisor', 'staff'] as $role) {
        \App\Models\Role::firstOrCreate(['name' => $role]);
    }

    $tenant = \App\Models\Tenant::create(['name' => $this->option('name'), 'status' => 'active']);
    $admin = \App\Models\User::create([
        'name' => $this->option('admin-name'),
        'email' => $email,
        'password' => \Illuminate\Support\Facades\Hash::make($password),
        'role_id' => \App\Models\Role::where('name', 'admin')->value('id'),
        'tenant_id' => $tenant->id,
    ]);
    $admin->forceFill(['email_verified_at' => now()])->save();

    $books = \App\Support\Tenancy::runAs($tenant->id, function () use ($tenant, $admin) {
        \App\Models\Setting::create([
            'shop_name_title_one' => $tenant->name,
            'phone_number' => $this->option('phone'),
            'currency' => 'Ks',
        ]);
        // A book shop is paid at the counter: Cash first, then the usual mobile payments
        foreach (['Cash', 'KBZPay', 'WavePay', 'AYA Pay'] as $method) {
            \App\Models\PaymentType::firstOrCreate(['name' => $method]);
        }
        \App\Support\Bookshop::copyUnit();

        if ($this->option('no-books')) {
            return 0;
        }

        auth()->setUser($admin);
        $categories = collect(\App\Support\BookCatalog::CATEGORIES)
            ->mapWithKeys(fn ($name) => [$name => \App\Models\Category::create(['name' => $name])->id]);

        foreach (\App\Support\BookCatalog::BOOKS as [$title, $author, $publisher, $language, $level, $year, $category, $price, $stock, $shelf]) {
            \App\Support\Bookshop::createBook([
                'title' => $title, 'author' => $author, 'publisher' => $publisher, 'language' => $language,
                'level' => $level, 'published_year' => $year, 'shelf' => $shelf, 'category_id' => $categories[$category],
                'price' => $price, 'cost' => round($price * 0.7, -2), 'stock' => $stock, 'low_stock_alert' => 2,
            ]);
        }

        return count(\App\Support\BookCatalog::BOOKS);
    });

    $this->info("Book shop \"{$tenant->name}\" is ready (shop ID {$tenant->id}). Log in with {$email}.");
    $this->info("{$books} books added.");
})->purpose('Create the book shop, its admin and the starting book list');
