<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('platform_ai_settings', function (Blueprint $table) {
            $table->boolean('vision_enabled')->default(false);
            $table->text('vision_url')->nullable();
            $table->text('vision_token')->nullable();
            $table->string('vision_model', 160)->default('Qdrant/clip-ViT-B-32-vision');
            $table->decimal('vision_match_threshold', 4, 3)->default(0.900);
            $table->decimal('vision_candidate_threshold', 4, 3)->default(0.750);
            $table->decimal('vision_match_margin', 4, 3)->default(0.050);
        });

        Schema::create('item_photos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('item_id')->constrained()->cascadeOnDelete();
            $table->string('path');
            $table->string('mime', 40);
            $table->char('sha256', 64);
            $table->unsignedInteger('width');
            $table->unsignedInteger('height');
            $table->string('status', 20)->default('pending');
            $table->string('model', 160)->nullable();
            $table->json('vector')->nullable();
            $table->json('quality')->nullable();
            $table->string('error_code', 30)->nullable();
            $table->timestamp('indexed_at')->nullable();
            $table->timestamps();
            $table->unique(['item_id', 'sha256']);
            $table->index(['tenant_id', 'status', 'model']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('item_photos');
        Schema::table('platform_ai_settings', fn (Blueprint $table) => $table->dropColumn([
            'vision_enabled', 'vision_url', 'vision_token', 'vision_model',
            'vision_match_threshold', 'vision_candidate_threshold', 'vision_match_margin',
        ]));
    }
};
