<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('invoices', function (Blueprint $table) {
    $table->id();
    $table->string('invoice_number')->unique();

    $table->enum('invoice_type', ['sell', 'return']);

    $table->string('buyer_name')->nullable();
    $table->string('buyer_phone')->nullable();
    $table->text('buyer_address')->nullable();

    $table->foreignId('seller_id')->constrained('users');

    $table->foreignId('original_invoice_id')
          ->nullable()
          ->constrained('invoices')
          ->nullOnDelete();

    $table->date('received_date')->nullable();
    $table->text('remark')->nullable();
    $table->decimal('lost_amount', 12, 2)->nullable();

    $table->foreignId('receiver_id')
          ->nullable()
          ->constrained('users');

    $table->decimal('total_price', 12, 2);
    $table->decimal('discount', 12, 2)->default(0);
    $table->decimal('net_total', 12, 2);

    $table->timestamps();
});

    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('invoices');
    }
};
