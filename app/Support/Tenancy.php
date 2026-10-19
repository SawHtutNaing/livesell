<?php

namespace App\Support;

use Illuminate\Support\Facades\Auth;

/**
 * Resolves the tenant (shop owner account) whose data the current request may see.
 *
 * The tenant comes from the logged-in user. Console commands, seeders and guests
 * have no tenant, so tenant scoping is skipped for them.
 */
class Tenancy
{
    protected static ?int $forcedTenantId = null;

    protected static bool $forced = false;

    public static function id(): ?int
    {
        if (static::$forced) {
            return static::$forcedTenantId;
        }

        $tenantId = Auth::check() ? Auth::user()->tenant_id : null;

        return $tenantId === null ? null : (int) $tenantId;
    }

    /**
     * True when the model belongs to the current tenant.
     */
    public static function owns($model): bool
    {
        return static::id() !== null && (int) $model->tenant_id === static::id();
    }

    /**
     * True when queries must be limited to one tenant (any logged-in user, or inside runAs()).
     */
    public static function active(): bool
    {
        return static::$forced || Auth::check();
    }

    /**
     * Run a callback as if the given tenant were logged in (seeders, super admin tools).
     */
    public static function runAs(?int $tenantId, callable $callback): mixed
    {
        [$prevForced, $prevId] = [static::$forced, static::$forcedTenantId];
        static::$forced = true;
        static::$forcedTenantId = $tenantId;

        try {
            return $callback();
        } finally {
            static::$forced = $prevForced;
            static::$forcedTenantId = $prevId;
        }
    }
}
