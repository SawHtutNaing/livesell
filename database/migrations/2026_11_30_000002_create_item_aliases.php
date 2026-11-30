<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('item_aliases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('item_id')->constrained()->cascadeOnDelete();
            $table->string('alias', 120);
            $table->string('normalized', 255);
            $table->timestamps();
            $table->unique(['item_id', 'normalized']);
            $table->index(['tenant_id', 'normalized']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('item_aliases');
    }
};
