<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Each shop's sidebar: link order and which links are shown
        Schema::table('settings', function (Blueprint $table) {
            $table->json('sidebar_menu')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('settings', function (Blueprint $table) {
            $table->dropColumn('sidebar_menu');
        });
    }
};
