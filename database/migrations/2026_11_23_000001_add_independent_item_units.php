<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['left_stock', 'quantity', 'cost_price', 'medium_price', 'wholesale_price'] as $column) {
            if (! Schema::hasColumn('item_unit', $column)) {
                Schema::table('item_unit', function (Blueprint $table) use ($column) {
                    match ($column) {
                        'left_stock' => $table->integer($column)->default(0),
                        'quantity' => $table->unsignedInteger($column)->default(0),
                        'cost_price' => $table->decimal($column, 12, 2)->default(0),
                        default => $table->decimal($column, 12, 2)->nullable(),
                    };
                });
            }
        }
        if (! Schema::hasColumn('items', 'unit_stock_migrated')) {
            Schema::table('items', fn (Blueprint $t) => $t->boolean('unit_stock_migrated')->default(false));
        }
        if (! Schema::hasColumn('invoice_items', 'price_level')) {
            Schema::table('invoice_items', fn (Blueprint $t) => $t->string('price_level', 16)->default('retail'));
        }
        foreach (['purchase_items', 'item_logs'] as $name) {
            if (! Schema::hasColumn($name, 'unit_id')) {
                Schema::table($name, fn (Blueprint $t) => $t->foreignId('unit_id')->nullable()->constrained('units')->restrictOnDelete());
            }
        }
        // Include every tenant, including older records with a null tenant_id.
        $tenants = DB::table('tenants')->pluck('id')->merge(DB::table('items')->distinct()->pluck('tenant_id'))->unique();
        foreach ($tenants as $tenantId) {
            DB::transaction(function () use ($tenantId) {
                $units = [];
                foreach (['Pcs', 'Dozen'] as $name) {
                    $units[$name] = DB::table('units')->where('tenant_id', $tenantId)->where('name', $name)->value('id')
                        ?? DB::table('units')->insertGetId(['tenant_id' => $tenantId, 'name' => $name, 'created_at' => now(), 'updated_at' => now()]);
                }
                $oldUnits = DB::table('units')->where('tenant_id', $tenantId)->pluck('name', 'id');
                DB::table('items')->where('tenant_id', $tenantId)->where('unit_stock_migrated', false)->orderBy('id')->chunkById(200, function ($items) use ($units, $oldUnits) {
                    foreach ($items as $item) {
                        $prices = DB::table('item_unit')->where('item_id', $item->id)->get();
                        $levelPrice = function ($name) use ($prices, $oldUnits) {
                            return $prices->first(fn ($r) => ($oldUnits[$r->unit_id] ?? '') === $name)?->price;
                        };
                        $retail = $levelPrice('လက်လီ') ?? $prices->sortBy('price')->first()?->price ?? 0;
                        $cost = (float) $item->each_price;
                        $stock = (int) $item->left_stock;
                        if ($item->has_variants) {
                            $variants = DB::table('item_variants')->where('item_id', $item->id)->get();
                            $stock = (int) $variants->sum('left_stock');
                            if ($stock > 0) {
                                $cost = $variants->sum(fn ($v) => $v->left_stock * (float) ($v->cost_price ?? $cost)) / $stock;
                            }
                        }
                        // Old price-tier pivots become the Pcs row. The item barcode stays on items.
                        DB::table('item_unit')->where('item_id', $item->id)->delete();
                        foreach ($units as $name => $unitId) {
                            DB::table('item_unit')->insert([
                                'tenant_id' => $item->tenant_id, 'item_id' => $item->id, 'unit_id' => $unitId,
                                'price' => $name === 'Pcs' ? $retail : 0,
                                'medium_price' => $name === 'Pcs' ? $levelPrice('လက်လတ်') : null,
                                'wholesale_price' => $name === 'Pcs' ? $levelPrice('လက်ကား') : null,
                                'left_stock' => $name === 'Pcs' ? $stock : 0,
                                'quantity' => $name === 'Pcs' ? max($stock, (int) $item->quantity) : 0,
                                'cost_price' => $name === 'Pcs' ? round($cost, 2) : 0,
                                'created_at' => now(), 'updated_at' => now(),
                            ]);
                        }
                        foreach (['invoice_items', 'purchase_items', 'item_logs'] as $table) {
                            DB::table($table)->where('item_id', $item->id)->update(['unit_id' => $units['Pcs']]);
                        }
                        DB::table('items')->where('id', $item->id)->update(['unit_stock_migrated' => true, 'has_variants' => false, 'left_stock' => $stock, 'each_price' => round($cost, 2)]);
                    }
                });
            });
        }
    }

    public function down(): void
    {
        throw new RuntimeException('Restore a database backup to reverse the stock-unit conversion.');
    }
};
