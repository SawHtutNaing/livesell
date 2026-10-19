<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Every table that holds one shop's business data.
     */
    private array $tables = [
        'units',
        'categories',
        'owners',
        'shops',
        'townships',
        'deliveries',
        'buyers',
        'settings',
        'items',
        'item_unit',
        'item_logs',
        'invoices',
        'invoice_items',
        'expense_groups',
        'expense_details',
        'logs',
    ];

    public function up(): void
    {
        foreach ($this->tables as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->foreignId('tenant_id')->nullable()->after('id')->constrained()->cascadeOnDelete();
            });
        }

        // Existing single-shop data becomes the first tenant, so nothing is lost on upgrade.
        if (DB::table('users')->exists()) {
            $tenantId = DB::table('tenants')->insertGetId([
                'name' => 'Default Shop',
                'status' => 'active',
                'expires_at' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::table('users')->whereNull('tenant_id')->where('is_super_admin', false)->update(['tenant_id' => $tenantId]);

            foreach ($this->tables as $name) {
                DB::table($name)->whereNull('tenant_id')->update(['tenant_id' => $tenantId]);
            }
        }

        // Codes, invoice numbers and delivery names only need to be unique inside one shop.
        Schema::table('items', function (Blueprint $table) {
            $table->dropUnique('items_code_unique');
            $table->unique(['tenant_id', 'code']);
        });

        Schema::table('invoices', function (Blueprint $table) {
            $table->dropUnique('invoices_invoice_number_unique');
            $table->unique(['tenant_id', 'invoice_number']);
        });

        Schema::table('deliveries', function (Blueprint $table) {
            $table->dropUnique('deliveries_name_unique');
            $table->unique(['tenant_id', 'name']);
        });
    }

    public function down(): void
    {
        Schema::table('deliveries', function (Blueprint $table) {
            $table->dropUnique(['tenant_id', 'name']);
            $table->unique('name');
        });

        Schema::table('invoices', function (Blueprint $table) {
            $table->dropUnique(['tenant_id', 'invoice_number']);
            $table->unique('invoice_number');
        });

        Schema::table('items', function (Blueprint $table) {
            $table->dropUnique(['tenant_id', 'code']);
            $table->unique('code');
        });

        foreach (array_reverse($this->tables) as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->dropConstrainedForeignId('tenant_id');
            });
        }
    }
};
