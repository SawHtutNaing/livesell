<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('buyers', function (Blueprint $table) {
            $table->integer('points')->default(0);
        });

        // Every change to a customer's points: earned on an invoice, used on an invoice,
        // added or taken off by hand, or given back when an invoice is deleted.
        Schema::create('buyer_point_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('buyer_id')->constrained()->cascadeOnDelete();
            $table->foreignId('invoice_id')->nullable()->constrained()->nullOnDelete();
            $table->string('invoice_number')->nullable(); // kept after the invoice is deleted
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type', 20); // earn | redeem | adjust | reverse
            $table->integer('change'); // + added, - taken off
            $table->integer('balance_after');
            $table->string('note')->nullable();
            $table->timestamps();

            $table->index(['buyer_id', 'id']);
        });

        Schema::table('invoices', function (Blueprint $table) {
            $table->foreignId('buyer_id')->nullable()->after('buyer_address')->constrained()->nullOnDelete();
            $table->integer('points_earned')->default(0);
            $table->integer('points_used')->default(0);
        });

        Schema::table('settings', function (Blueprint $table) {
            // Suggest 1 point for every this many Ks of the invoice total; null = no suggestion
            $table->unsignedInteger('points_per_amount')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('settings', function (Blueprint $table) {
            $table->dropColumn('points_per_amount');
        });

        Schema::table('invoices', function (Blueprint $table) {
            $table->dropConstrainedForeignId('buyer_id');
            $table->dropColumn(['points_earned', 'points_used']);
        });

        Schema::dropIfExists('buyer_point_logs');

        Schema::table('buyers', function (Blueprint $table) {
            $table->dropColumn('points');
        });
    }
};
