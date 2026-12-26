<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['purchases', 'supplier_payments'] as $table) {
            Schema::table($table, function (Blueprint $table) {
                $table->unsignedBigInteger('supplier_id')->nullable()->change();
            });
        }

        foreach (['items', 'item_logs'] as $table) {
            Schema::table($table, function (Blueprint $table) {
                $table->foreignId('supplier_id')->nullable()->constrained()->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        foreach (['purchases', 'supplier_payments'] as $table) {
            if (DB::table($table)->whereNull('supplier_id')->exists()) {
                throw new RuntimeException('Assign suppliers to unknown purchases and their payments before rolling back.');
            }
        }

        foreach (['purchases', 'supplier_payments'] as $table) {
            Schema::table($table, function (Blueprint $table) {
                $table->unsignedBigInteger('supplier_id')->nullable(false)->change();
            });
        }

        foreach (['item_logs', 'items'] as $table) {
            Schema::table($table, function (Blueprint $table) {
                $table->dropConstrainedForeignId('supplier_id');
            });
        }
    }
};
