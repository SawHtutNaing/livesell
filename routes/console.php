<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Create the platform owner account that manages shop accounts (tenants).
// Usage: php artisan app:make-super-admin you@example.com --name="Your Name"
Artisan::command('app:make-super-admin {email? : Login email (asked when left out)} {--name=Super Admin}', function (?string $email = null) {
    // The email is the login: ask until it is a real address
    $email = trim((string) $email);
    while (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
        if ($email !== '') {
            $this->error("\"{$email}\" is not an email address.");
        }
        $email = trim((string) $this->ask('Email (used to log in)'));
    }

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
        'role_id' => $user->role_id ?? \App\Models\Role::firstOrCreate(['name' => 'admin'])->id,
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


// Customer photos sent to shop bots are kept 90 days (messages stay); every shop at once.
Artisan::command('telegram:prune-photos {--days=90}', function () {
    $before = now()->subDays((int) $this->option('days'));
    $count = 0;
    \App\Models\TelegramMessage::withoutGlobalScopes()
        ->where('sender', 'customer')->whereNotNull('photo_path')->where('created_at', '<', $before)
        ->chunkById(200, function ($messages) use (&$count) {
            foreach ($messages as $m) {
                \Illuminate\Support\Facades\Storage::disk('local')->delete($m->photo_path);
                $m->forceFill(['photo_path' => null])->saveQuietly();
                $count++;
            }
        });
    $this->info("{$count} old customer photo(s) deleted.");
})->purpose('Delete Telegram customer photos older than 90 days (the messages are kept)');

\Illuminate\Support\Facades\Schedule::command('telegram:prune-photos')->dailyAt('03:10');
