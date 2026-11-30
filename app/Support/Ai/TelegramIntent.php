<?php

namespace App\Support\Ai;

use App\Models\PlatformAiSetting;
use App\Models\TelegramBot;
use App\Models\Tenant;
use App\Support\Features;
use App\Support\Telegram\MyanmarText;
use Illuminate\Support\Facades\RateLimiter;

class TelegramIntent
{
    public function extract(TelegramBot $bot, string $text): ?array
    {
        if (! $bot->ai_enabled || ! Features::enabled('ai', $bot->tenant_id)
            || trim($text) === '' || mb_strlen($text) > 1000) {
            return null;
        }

        $settings = PlatformAiSetting::current();
        if (! $settings->enabled) {
            return null;
        }

        $limit = 'telegram-ai:'.$bot->tenant_id;
        if (RateLimiter::tooManyAttempts($limit, 30)) {
            return null;
        }
        RateLimiter::hit($limit, 60);

        foreach (array_keys(PlatformAiSetting::PROVIDERS) as $provider) {
            $settings->refresh();
            if (! $settings->enabled || ! $this->allowed($bot)) {
                return null;
            }
            $key = $settings->{$provider.'_api_key'};
            if (! filled($key)) {
                continue;
            }
            try {
                $intent = app(IntentClient::class)->extract($provider, $key, $settings->{$provider.'_model'}, MyanmarText::normalize($text));

                return $settings->fresh()->enabled && $this->allowed($bot) ? $intent + ['provider' => $provider] : null;
            } catch (AiConnectionException) {
                // Provider messages and credentials are never copied into replies or logs.
            }
        }

        return null;
    }

    private function allowed(TelegramBot $bot): bool
    {
        $tenant = Tenant::find($bot->tenant_id);

        return $bot->fresh()?->ai_enabled && $tenant?->isActive() && $tenant->telegram_enabled && $tenant->ai_enabled;
    }
}
