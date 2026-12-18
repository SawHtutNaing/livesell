<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payment_types', function (Blueprint $table) {
            $table->boolean('is_default')->default(false);
        });
        $ids = DB::table('payment_types')->groupBy('tenant_id')->selectRaw('MIN(id) as id')->pluck('id');
        DB::table('payment_types')->whereIn('id', $ids)->update(['is_default' => true]);
    }

    public function down(): void
    {
        Schema::table('payment_types', fn (Blueprint $table) => $table->dropColumn('is_default'));
    }
};
