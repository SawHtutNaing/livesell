<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The three roles every install needs (admin, supervisor, staff). They used to come only from
 * RoleSeeder, so a fresh database had none and creating the super admin or a shop failed.
 * Roles that already exist are left as they are.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['admin', 'supervisor', 'staff'] as $name) {
            if (! DB::table('roles')->where('name', $name)->exists()) {
                DB::table('roles')->insert(['name' => $name, 'created_at' => now(), 'updated_at' => now()]);
            }
        }
    }

    public function down(): void
    {
        // Roles stay: users point to them.
    }
};
