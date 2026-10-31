<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Cost of one piece on the day it was sold, so later price changes do not change old profit
        Schema::table('invoice_items', function (Blueprint $table) {
            $table->decimal('unit_cost', 12, 2)->nullable()->after('each_price');
        });

        // Old lines: the best we know is the item's cost price today
        DB::statement('UPDATE invoice_items SET unit_cost = (SELECT items.each_price FROM items WHERE items.id = invoice_items.item_id) WHERE unit_cost IS NULL');

        // Warn on the dashboard when stock (in pieces) falls to this number or below
        Schema::table('items', function (Blueprint $table) {
            $table->unsignedInteger('low_stock_alert')->nullable()->after('left_stock');
        });
    }

    public function down(): void
    {
        Schema::table('invoice_items', function (Blueprint $table) {
            $table->dropColumn('unit_cost');
        });
        Schema::table('items', function (Blueprint $table) {
            $table->dropColumn('low_stock_alert');
        });
    }
};
