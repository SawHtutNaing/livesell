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
        'barcode',
        'input_date',
        'quantity',
        'category_id',
        'each_price',
        'total_cost_price',
        'left_stock',
        'low_stock_alert',
        'image',
        'owner_id',
    ];

    protected $casts = [
        'input_date' => 'date'
    ];

    /**
     * Items whose stock (pieces) is at or below the minimum set for them.
     */
    public function scopeLowStock($query)
    {
        return $query->whereNotNull('low_stock_alert')->whereColumn('left_stock', '<=', 'low_stock_alert');
    }

    /**
     * The item with this barcode (or, if none, this shop code). Used by barcode scanners,
     * which type the code and press Enter.
     */
    public static function findByScan(string $code): ?self
    {
        $code = trim($code);
        if ($code === '') {
            return null;
        }

        return static::where('barcode', $code)->first() ?? static::where('code', $code)->first();
    }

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
