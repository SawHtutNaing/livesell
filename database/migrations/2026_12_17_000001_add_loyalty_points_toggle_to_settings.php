<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('settings', function (Blueprint $table) {
            $table->boolean('loyalty_points_enabled')->default(false);
        });
        \Illuminate\Support\Facades\DB::table('settings')->update([
            'loyalty_points_enabled' => false,
            'variant_size' => false,
            'variant_color' => false,
            'variant_sizes' => null,
            'variant_colors' => null,
        ]);
    }

    public function down(): void
    {
        Schema::table('settings', function (Blueprint $table) {
            $table->dropColumn('loyalty_points_enabled');
        });
    }
};
