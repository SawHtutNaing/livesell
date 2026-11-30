<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use App\Support\Telegram\MyanmarText;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class ItemAlias extends Model
{
    use BelongsToTenant;

    protected $fillable = ['item_id', 'alias'];

    protected static function booted(): void
    {
        static::saving(function (ItemAlias $alias) {
            $item = Item::findOrFail($alias->item_id);
            $alias->tenant_id = $item->tenant_id;
            $alias->alias = trim(preg_replace('/\s+/u', ' ', $alias->alias));
            $alias->normalized = static::normalize($alias->alias);
            if ($alias->normalized === '' || mb_strlen($alias->alias) > 120 || mb_strlen($alias->normalized) > 255) {
                throw ValidationException::withMessages(['aliases' => __('Each alias must contain 1 to 120 characters.')]);
            }
        });
    }

    public static function normalize(string $alias): string
    {
        return mb_strtolower(MyanmarText::normalize($alias));
    }

    public function item()
    {
        return $this->belongsTo(Item::class);
    }
}
