<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('platform_ai_settings', function (Blueprint $table) {
            $table->id();
            $table->boolean('enabled')->default(false);
            $table->text('groq_api_key')->nullable();
            $table->string('groq_model', 100)->default('openai/gpt-oss-20b');
            $table->text('gemini_api_key')->nullable();
            $table->string('gemini_model', 100)->default('gemini-3.5-flash-lite');
            $table->timestamps();
        });

        Schema::table('telegram_bots', function (Blueprint $table) {
            $table->boolean('ai_enabled')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('telegram_bots', fn (Blueprint $table) => $table->dropColumn('ai_enabled'));
        Schema::dropIfExists('platform_ai_settings');
    }
};
