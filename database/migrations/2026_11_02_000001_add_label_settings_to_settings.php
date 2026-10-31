<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Barcode sticker preferences: size, what is shown, A4 alignment
        Schema::table('settings', function (Blueprint $table) {
            $table->json('label_settings')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('settings', function (Blueprint $table) {
            $table->dropColumn('label_settings');
        });
    }
};
