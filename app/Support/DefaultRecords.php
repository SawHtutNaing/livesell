<?php

namespace App\Support;

use App\Models\{Owner, Shop, Tenant};
use Illuminate\Support\Facades\DB;

/** One active shop and owner per account. Historical records keep their references. */
class DefaultRecords
{
    public static function shop(): Shop
    {
        return self::first(Shop::class);
    }

    public static function owner(): Owner
    {
        return self::first(Owner::class);
    }

    private static function first(string $model): Shop|Owner
    {
        if ($record = $model::orderBy('id')->first()) { return $record; }

        return DB::transaction(function () use ($model) {
            $tenant = Tenant::whereKey(Tenancy::id())->lockForUpdate()->firstOrFail();
            return $model::orderBy('id')->first()
                ?? $model::create(['name' => $model === Shop::class ? $tenant->name : 'Shop']);
        });
    }
}
