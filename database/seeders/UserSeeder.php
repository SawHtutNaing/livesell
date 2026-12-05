<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Role;
use App\Models\Tenant;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $adminRole = Role::where('name', 'admin')->first();
        $staffRole = Role::where('name', 'staff')->first();
        $supervisorRole = Role::where('name', 'supervisor')->first();

        // Seeded accounts must set a PIN using app:set-user-pin before signing in.
        // Platform owner: manages shop accounts only, belongs to no shop.
        User::forceCreate([
            'name' => 'Super Admin',
            'username' => 'superadmin',
            'password' => Hash::make(\Illuminate\Support\Str::random(60)),
            'role_id' => $adminRole->id,
            'tenant_id' => null,
            'is_super_admin' => true,
            'email_verified_at' => now(),
        ]);

        $tenant = Tenant::create([
            'name' => 'Demo Shop',
            'status' => 'active',
            'expires_at' => null,
        ]);

        \App\Support\Tenancy::runAs($tenant->id, fn () => \App\Models\PaymentType::createDefaults());

        User::create([
            'name' => 'Admin User',
            'username' => 'admin',
            'password' => Hash::make(\Illuminate\Support\Str::random(60)),
            'role_id' => $adminRole->id,
            'tenant_id' => $tenant->id,
        ]);

        User::create([
            'name' => 'supervisor User',
            'username' => 'supervisor',
            'password' => Hash::make(\Illuminate\Support\Str::random(60)),
            'role_id' => $supervisorRole->id,
            'tenant_id' => $tenant->id,
        ]);

        User::create([
            'name' => 'Staff User',
            'username' => 'staff',
            'password' => Hash::make(\Illuminate\Support\Str::random(60)),
            'role_id' => $staffRole->id,
            'tenant_id' => $tenant->id,
        ]);
    }
}
