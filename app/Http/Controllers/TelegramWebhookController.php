<?php

namespace App\Http\Controllers;

use App\Models\TelegramBot;
use App\Models\Tenant;
use App\Support\Telegram\ShopBot;
use App\Support\Tenancy;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * Telegram calls this for every message to a shop's bot. The URL carries the bot's secret and
 * Telegram sends it again in a header; both must match. We answer Telegram at once and reply to
 * text replies right after; photo matching runs on the dedicated vision queue.
 */
class TelegramWebhookController extends Controller
{
    public function __invoke(Request $request, int $bot, string $secret)
    {
        $telegramBot = TelegramBot::withoutGlobalScopes()->find($bot);
        abort_unless(
            $telegramBot && $telegramBot->webhook_secret
            && hash_equals($telegramBot->webhook_secret, $secret)
            && hash_equals($telegramBot->webhook_secret, (string) $request->header('X-Telegram-Bot-Api-Secret-Token')),
            404
        );

        // Shop switched off, expired or suspended: say "ok" so Telegram does not retry, and stay quiet
        $tenant = Tenant::find($telegramBot->tenant_id);
        if (! $tenant || ! $tenant->isActive() || ! $tenant->telegram_enabled || ! $telegramBot->isConnected()) {
            return response()->json(['ok' => true]);
        }

        $update = $request->json()->all();
        defer(function () use ($telegramBot, $update) {
            try {
                Tenancy::runAs($telegramBot->tenant_id, fn () => (new ShopBot($telegramBot))->handle($update));
            } catch (\Throwable $e) {
                Log::error('Telegram update failed', ['tenant' => $telegramBot->tenant_id, 'error' => $e->getMessage()]);
            }
        });

        return response()->json(['ok' => true]);
    }
}
