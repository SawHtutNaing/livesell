<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('item_logs', function (Blueprint $table) {
            $table->decimal('baht_exchange_rate', 16, 6)->nullable();
            $table->index(['tenant_id', 'item_id', 'type', 'id'], 'item_logs_history_index');
        });
        Schema::table('purchases', function (Blueprint $table) {
            $table->decimal('baht_exchange_rate', 16, 6)->nullable();
        });
        Schema::table('invoice_items', function (Blueprint $table) {
            $table->index(['tenant_id', 'item_id', 'id'], 'invoice_items_history_index');
        });
    }

    public function down(): void
    {
        Schema::table('invoice_items', function (Blueprint $table) {
            $table->dropIndex('invoice_items_history_index');
        });
        Schema::table('purchases', function (Blueprint $table) {
            $table->dropColumn('baht_exchange_rate');
        });
        Schema::table('item_logs', function (Blueprint $table) {
            $table->dropIndex('item_logs_history_index');
            $table->dropColumn('baht_exchange_rate');
        });
    }
};
