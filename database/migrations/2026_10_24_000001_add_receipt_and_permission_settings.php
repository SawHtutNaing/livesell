<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('settings', function (Blueprint $table) {
            // Which lines print on the receipt; null = defaults (Setting::RECEIPT_FIELDS)
            $table->json('receipt_fields')->nullable();
            // How the logo is turned into black dots: line (sharp), bold (thicker lines), photo (dither)
            $table->string('logo_print_mode', 10)->default('bold');
            $table->string('logo_size', 10)->default('medium');
            // Page permissions for supervisor and staff; null = defaults (App\Support\Permissions)
            $table->json('role_permissions')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('settings', function (Blueprint $table) {
            $table->dropColumn(['receipt_fields', 'logo_print_mode', 'logo_size', 'role_permissions']);
        });
    }
};
