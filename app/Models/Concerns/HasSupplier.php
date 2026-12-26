<?php

namespace App\Models\Concerns;

use App\Models\Supplier;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

trait HasSupplier
{
    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function supplierLabel(): string
    {
        return $this->supplier_id === null ? __('Unknown supplier') : ($this->supplier?->name ?? '—');
    }

    public function scopeFilterSupplier(Builder $query, ?string $filter): Builder
    {
        return match ($filter) {
            null, '' => $query,
            'known' => $query->whereNotNull('supplier_id'),
            'unknown' => $query->whereNull('supplier_id'),
            default => $query->where('supplier_id', ctype_digit($filter) ? $filter : 0),
        };
    }
}
