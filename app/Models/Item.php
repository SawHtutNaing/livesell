<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class Item extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'name',
        'code',
        'input_date',
        'quantity',
        'category_id',
        'each_price',
        'total_cost_price',
        'left_stock',
        'image',
        'owner_id',
    ];

    protected $casts = [
        'input_date' => 'date'
    ];

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function owner()
    {
        return $this->belongsTo(Owner::class);
    }

    public function invoiceItems()
    {
        return $this->hasMany(InvoiceItem::class);
    }

    // Accessor to get total sold quantity
    public function getTotalSoldQuantityAttribute()
    {
        return $this->invoiceItems->sum('quantity');
    }

    public function unitPrices()
{
    return $this->hasMany(ItemUnit::class);
}

public function units()
{
    return $this->belongsToMany(Unit::class, 'item_unit')
        ->withPivot('id', 'price')
        ->withTimestamps();
}

public function logs()
{
    return $this->hasMany(ItemLog::class)->latest();
}
}
