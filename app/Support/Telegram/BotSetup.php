<?php

namespace App\Support\Telegram;

use App\Models\TelegramBot;
use Illuminate\Support\Str;

/** Connects a shop's bot to SmartWear: checks the token and points Telegram's webhook at us. */
class BotSetup
{
    /** BotFather tokens look like 123456789:AAF... */
    public const TOKEN_PATTERN = '/^\d{5,15}:[A-Za-z0-9_-]{30,}$/';

    /**
     * @throws TelegramError when Telegram refuses the token or the webhook
     */
    public static function connect(TelegramBot $bot, string $token, ?TelegramApi $api = null): void
    {
        $api ??= new TelegramApi($token);
        $me = $api->getMe();
        $secret = Str::random(48);

        $bot->forceFill(['webhook_secret' => $secret])->save();
        $api->call('setWebhook', [
            'url' => route('telegram.webhook', ['bot' => $bot->id, 'secret' => $secret]),
            'secret_token' => $secret,
            'allowed_updates' => ['message', 'callback_query'],
            'drop_pending_updates' => true,
        ]);
        $api->call('setMyCommands', ['commands' => [['command' => 'start', 'description' => 'စတင်ရန် / Start']]]);

        $bot->forceFill([
            'token' => $token,
            'username' => $me['username'] ?? null,
            'bot_name' => $me['first_name'] ?? null,
            'connected_at' => now(),
            'last_update_at' => null,
            'last_from_name' => null,
        ])->save();
    }

    public static function disconnect(TelegramBot $bot, ?TelegramApi $api = null): void
    {
        if (filled($bot->token)) {
            try {
                ($api ?? new TelegramApi($bot->token))->call('deleteWebhook', ['drop_pending_updates' => true]);
            } catch (\Throwable) {
                // the token may already be revoked; we forget it anyway
            }
        }

        $bot->forceFill(['token' => null, 'webhook_secret' => null, 'connected_at' => null, 'username' => null, 'bot_name' => null])->save();
    }
}
