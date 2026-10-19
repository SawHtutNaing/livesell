<?php

namespace App\Models\Scopes;

use App\Support\Tenancy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

class TenantScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        if (! Tenancy::active()) {
            return;
        }

        $tenantId = Tenancy::id();
        $column = $model->qualifyColumn('tenant_id');

        // A user without a tenant (the super admin) sees no shop data at all.
        $tenantId === null
            ? $builder->whereNull($column)
            : $builder->where($column, $tenantId);
    }
}
