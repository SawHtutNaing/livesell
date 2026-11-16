<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Telegram bot per shop:
 * - tenants.telegram_enabled / ai_enabled: switched on per shop by the super admin (off by default)
 * - telegram_bots: the shop's own bot (token from BotFather) and what it shows customers
 * - telegram_customers: everyone who wrote to the shop's bot, and who answers them (bot or staff)
 * - telegram_messages: the whole conversation, both ways
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->boolean('telegram_enabled')->default(false)->after('expires_at');
            $table->boolean('ai_enabled')->default(false)->after('telegram_enabled');
        });

        Schema::create('telegram_bots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->unique()->constrained()->cascadeOnDelete();
            $table->text('token')->nullable();                 // encrypted
            $table->string('username')->nullable();
            $table->string('bot_name')->nullable();
            $table->string('webhook_secret', 64)->nullable();
            $table->timestamp('connected_at')->nullable();
            $table->timestamp('last_update_at')->nullable();   // last message received (for "test")
            $table->string('last_from_name')->nullable();
            $table->string('price_level', 20)->default('retail');
            $table->boolean('show_quantity')->default(false);
            $table->text('welcome_text')->nullable();
            $table->string('contact_phone')->nullable();
            $table->text('contact_text')->nullable();
            $table->timestamps();
        });

        Schema::create('telegram_customers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->bigInteger('chat_id');
            $table->string('first_name')->nullable();
            $table->string('last_name')->nullable();
            $table->string('username')->nullable();
            $table->string('mode', 10)->default('bot');         // bot | staff
            $table->foreignId('mode_changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('mode_changed_at')->nullable();
            $table->unsignedInteger('unread_count')->default(0);
            $table->timestamp('last_message_at')->nullable();
            $table->string('last_message_preview')->nullable();
            $table->timestamp('blocked_at')->nullable();         // the customer blocked the bot
            $table->timestamps();

            $table->unique(['tenant_id', 'chat_id']);
            $table->index(['tenant_id', 'last_message_at']);
        });

        Schema::create('telegram_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('telegram_customer_id')->constrained()->cascadeOnDelete();
            $table->string('direction', 3);                      // in | out
            $table->string('sender', 10);                        // customer | bot | staff
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type', 10)->default('text');         // text | photo | other
            $table->text('text')->nullable();
            $table->string('photo_path')->nullable();
            $table->bigInteger('telegram_message_id')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();

            $table->index(['telegram_customer_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('telegram_messages');
        Schema::dropIfExists('telegram_customers');
        Schema::dropIfExists('telegram_bots');
        Schema::table('tenants', function (Blueprint $table) {
            $table->dropColumn(['telegram_enabled', 'ai_enabled']);
        });
    }
};
