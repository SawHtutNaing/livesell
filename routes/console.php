<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Create the platform owner account. Credentials are entered through hidden prompts.
Artisan::command('app:make-super-admin {username? : Login username} {--name=Super Admin}', function (?string $username = null) {
    $username = strtolower(trim((string) $username));
    while (! preg_match('/^[a-z0-9][a-z0-9._-]{2,49}$/D', $username)) {
        if ($username !== '') { $this->error('Username is invalid.'); }
        $username = strtolower(trim((string) $this->ask('Username (used to log in)')));
    }
    $pin = (string) $this->secret('PIN (6-12 digits)');
    $confirmation = (string) $this->secret('Confirm PIN');
    if (! preg_match('/^[0-9]{6,12}$/D', $pin) || $pin !== $confirmation) {
        $this->error('PINs must match and contain 6-12 digits.');
        return 1;
    }
    $user = \App\Models\User::where('username', $username)->first() ?? new \App\Models\User();
    if ($user->exists && $user->tenant_id && ! $this->confirm("{$username} belongs to a shop. Making it super admin removes it from that shop. Continue?")) { return 1; }
    $user->forceFill([
        'name' => $user->name ?? $this->option('name'), 'username' => $username,
        'password' => \Illuminate\Support\Facades\Hash::make($pin), 'pin_set_at' => now(),
        'remember_token' => \Illuminate\Support\Str::random(60),
        'role_id' => $user->role_id ?? \App\Models\Role::firstOrCreate(['name' => 'admin'])->id,
        'tenant_id' => null, 'is_super_admin' => true,
    ])->save();
    $this->info("{$username} is now the super admin.");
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

