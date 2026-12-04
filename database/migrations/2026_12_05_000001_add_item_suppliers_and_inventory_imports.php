<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('items', 'supplier_id')) {
            Schema::table('items', fn (Blueprint $table) => $table->foreignId('supplier_id')->nullable()->constrained('suppliers')->nullOnDelete());
        }
        if (! Schema::hasTable('inventory_imports')) {
            Schema::create('inventory_imports', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
                $table->string('source_key');
                $table->string('source_sha256', 64);
                $table->string('backup_path');
                $table->timestamp('imported_at');
                $table->unique(['tenant_id', 'source_key']);
            });
        }
        // Keep the same physical unit ID, stock and invoice references; only its name changes.
        foreach (DB::table('units')->where('name', 'Dozen')->get() as $unit) {
            $duplicates = DB::table('units')->where('tenant_id', $unit->tenant_id)->where('name', 'Dz')->pluck('id');
            foreach ($duplicates as $duplicateId) {
                foreach (['item_unit', 'item_logs', 'invoice_items', 'purchase_items', 'item_variant_prices'] as $table) {
                    if (DB::table($table)->where('unit_id', $duplicateId)->exists()) {
                        throw new RuntimeException('Both Dz and Dozen are in use. Reconcile these units before renaming.');
                    }
                }
                DB::table('units')->where('id', $duplicateId)->delete();
            }
            DB::table('units')->where('id', $unit->id)->update(['name' => 'Dz']);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_imports');
        Schema::table('items', fn (Blueprint $table) => $table->dropConstrainedForeignId('supplier_id'));
        DB::table('units')->where('name', 'Dz')->update(['name' => 'Dozen']);
    }
};
