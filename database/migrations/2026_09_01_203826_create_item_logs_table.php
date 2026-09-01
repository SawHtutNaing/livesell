<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('item_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('item_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->enum('type', ['in', 'out'])->default('in');
            $table->unsignedInteger('quantity');
            $table->decimal('each_price', 10, 2);
            $table->decimal('total_cost_price', 12, 2);
            $table->string('note')->nullable();
            $table->timestamps();
        });

        // Backfill: one "in" log per existing item reflecting its current state,
        // and reset left_stock to match quantity as the new baseline.
        $items = DB::table('items')->get();

        foreach ($items as $item) {
            DB::table('item_logs')->insert([
                'item_id' => $item->id,
                'user_id' => null,
                'type' => 'in',
                'quantity' => $item->quantity,
                'each_price' => $item->each_price,
                'total_cost_price' => $item->quantity * $item->each_price,
                'note' => 'Initial stock (migrated)',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::table('items')->where('id', $item->id)->update([
                'left_stock' => $item->quantity,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('item_logs');
    }
};
