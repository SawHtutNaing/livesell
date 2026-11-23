<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class ItemLog extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'item_id',
        'item_variant_id', 'unit_id',
        'user_id',
        'type',
        'quantity',
        'each_price',
        'total_cost_price',
        'note',
    ];

    protected $casts = [
        'each_price' => 'decimal:2',
        'total_cost_price' => 'decimal:2',
    ];

    public function item()
    {
        return $this->belongsTo(Item::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function unit()
    {
        return $this->belongsTo(Unit::class);
    }

    public function variant()
    {
        return $this->belongsTo(ItemVariant::class, 'item_variant_id');
    }
}
