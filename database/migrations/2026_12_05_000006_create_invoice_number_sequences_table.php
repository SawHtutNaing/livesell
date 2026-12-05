<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoice_number_sequences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->date('number_date');
            $table->string('prefix', 3);
            $table->unsignedBigInteger('last_number')->default(0);
            $table->timestamps();
            $table->unique(['tenant_id', 'number_date', 'prefix'], 'invoice_number_sequence_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoice_number_sequences');
    }
};
