<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class ItemUnit extends Model
{
    use BelongsToTenant;

    protected $table = 'item_unit';

    protected $fillable = ['item_id', 'unit_id', 'price', 'medium_price', 'wholesale_price', 'special_price', 'cost_price', 'quantity', 'left_stock'];

    protected $casts = [
        'price' => 'decimal:2',
        'cost_price' => 'decimal:2',
        'medium_price' => 'decimal:2',
        'wholesale_price' => 'decimal:2',
        'special_price' => 'decimal:2',
        'left_stock' => 'integer',
        'quantity' => 'integer',
    ];

    public function priceFor(string $level): ?float
    {
        $field = match ($level) {
            'retail' => 'price', 'medium' => 'medium_price', 'wholesale' => 'wholesale_price',
            'special' => 'special_price',
            default => throw new \InvalidArgumentException('Unknown price level'),
        };
        return $this->$field === null ? null : (float) $this->$field;
    }

    public function item()
    {
        return $this->belongsTo(Item::class);
    }

    public function unit()
    {
        return $this->belongsTo(Unit::class);
    }
}
