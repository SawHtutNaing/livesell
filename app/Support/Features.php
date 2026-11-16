<?php

namespace App\Support;

use App\Models\Tenant;

/**
 * Paid extras the super admin switches on per shop (all off by default):
 * - telegram: the shop's Telegram bot and its chat page
 * - ai: AI on top of the bot (understanding free text, finding items by photo); needs telegram
 */
class Features
{
    public const ALL = ['telegram', 'ai'];

    /** @var array<int, array<string, bool>> per tenant, for this request */
    private static array $cache = [];

    public static function enabled(string $feature, ?int $tenantId = null): bool
    {
        $tenantId ??= Tenancy::id();
        if (! $tenantId || ! in_array($feature, self::ALL, true)) {
            return false;
        }

        if (! isset(static::$cache[$tenantId])) {
            $tenant = Tenant::find($tenantId);
            static::$cache[$tenantId] = [
                'telegram' => (bool) $tenant?->telegram_enabled,
                'ai' => (bool) ($tenant?->telegram_enabled && $tenant?->ai_enabled),
            ];
        }

        return static::$cache[$tenantId][$feature];
    }

    public static function flush(): void
    {
        static::$cache = [];
    }
}
