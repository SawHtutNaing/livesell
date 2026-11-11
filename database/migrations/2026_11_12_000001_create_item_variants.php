<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // A sellable version of an item: size and/or colour (both optional), own barcode, cost and stock
        Schema::create('item_variants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('item_id')->constrained()->cascadeOnDelete();
            $table->string('size', 50)->nullable();
            $table->string('color', 50)->nullable();
            $table->string('option_key', 110)->default('');   // "size|color", so the same pair is never added twice
            $table->boolean('is_default')->default(false);      // the item itself, before it had sizes/colours
            $table->boolean('active')->default(true);
            $table->string('barcode', 64)->nullable();
            $table->decimal('cost_price', 12, 2)->nullable();  // empty = the item's cost price
            $table->integer('left_stock')->default(0);
            $table->unsignedInteger('low_stock_alert')->nullable();
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();

            $table->unique(['item_id', 'option_key']);
            $table->unique(['tenant_id', 'barcode']);
        });

        // A variant's own selling price for a unit (empty = the item's unit price)
        Schema::create('item_variant_prices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('item_variant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('unit_id')->constrained()->cascadeOnDelete();
            $table->decimal('price', 12, 2);
            $table->timestamps();

            $table->unique(['item_variant_id', 'unit_id']);
        });

        Schema::table('items', function (Blueprint $table) {
            $table->boolean('has_variants')->default(false)->after('left_stock');
        });

        foreach (['invoice_items', 'purchase_items', 'item_logs'] as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->foreignId('item_variant_id')->nullable()->after('item_id')->constrained('item_variants')->nullOnDelete();
            });
        }

        // Which options the shop uses, and its ready-made lists
        Schema::table('settings', function (Blueprint $table) {
            $table->boolean('variant_size')->default(false);
            $table->boolean('variant_color')->default(false);
            $table->json('variant_sizes')->nullable();
            $table->json('variant_colors')->nullable();
        });

        // Every existing item gets its default variant, and old lines point to it
        $now = now();
        DB::table('items')->orderBy('id')->chunkById(500, function ($items) use ($now) {
            DB::table('item_variants')->insert($items->map(fn ($item) => [
                'tenant_id' => $item->tenant_id,
                'item_id' => $item->id,
                'option_key' => '',
                'is_default' => true,
                'left_stock' => (int) $item->left_stock,
                'created_at' => $now,
                'updated_at' => $now,
            ])->all());
        });
        foreach (['invoice_items', 'purchase_items', 'item_logs'] as $name) {
            DB::statement("UPDATE {$name} SET item_variant_id = (SELECT item_variants.id FROM item_variants WHERE item_variants.item_id = {$name}.item_id AND item_variants.is_default = 1) WHERE item_variant_id IS NULL");
        }
    }

    public function down(): void
    {
        foreach (['invoice_items', 'purchase_items', 'item_logs'] as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->dropConstrainedForeignId('item_variant_id');
            });
        }
        Schema::table('settings', function (Blueprint $table) {
            $table->dropColumn(['variant_size', 'variant_color', 'variant_sizes', 'variant_colors']);
        });
        Schema::table('items', function (Blueprint $table) {
            $table->dropColumn('has_variants');
        });
        Schema::dropIfExists('item_variant_prices');
        Schema::dropIfExists('item_variants');
    }
};
