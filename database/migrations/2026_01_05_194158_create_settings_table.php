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
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('shop_name_title_one')->nullable();
            $table->string('shop_name_title_two')->nullable();
            $table->string('currency')->nullable();
            $table->string('logo')->nullable(); // Store path to logo
            $table->string('phone_number')->nullable();
            $table->text('thank_you_text')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('settings');
    }
};
