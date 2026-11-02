<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Stock moves by the invoice quantity only; a unit is just a name with its own price.
    public function up(): void
    {
        Schema::table('units', function (Blueprint $table) {
            $table->dropColumn('count');
        });
    }

    public function down(): void
    {
        Schema::table('units', function (Blueprint $table) {
            $table->integer('count')->default(0);
        });
    }
};
