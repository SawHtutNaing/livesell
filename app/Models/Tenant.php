<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Tenant extends Model
{
    use HasFactory;

    public const TRIAL_DAYS = 14;

    protected $fillable = ['name', 'status', 'expires_at', 'telegram_enabled', 'ai_enabled', 'demo_profile'];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'telegram_enabled' => 'boolean',
            'ai_enabled' => 'boolean',
        ];
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function isActive(): bool
    {
        return $this->status === 'active'
            && ($this->expires_at === null || $this->expires_at->isFuture());
    }
}
