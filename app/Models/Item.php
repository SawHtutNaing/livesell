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
        'unit_stock_migrated',
        'low_stock_alert',
        'image',
        'owner_id',
        'supplier_id',
    ];

    protected $casts = [
        'input_date' => 'date',
        'unit_stock_migrated' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::created(function (Item $item) {
            $item->forceFill(['unit_stock_migrated' => true])->save();
            foreach (['Pcs', 'Dz'] as $name) {
                $unit = Unit::firstOrCreate(['name' => $name]);
                $item->unitPrices()->create(['unit_id' => $unit->id, 'price' => 0,
                    'cost_price' => $name === 'Pcs' ? $item->each_price : 0,
                    'left_stock' => $name === 'Pcs' ? (int) $item->left_stock : 0,
                    'quantity' => $name === 'Pcs' ? (int) $item->quantity : 0]);
            }
        });
    }

    public function scopeLowStock($query)
    {
        return $query->whereNotNull('low_stock_alert')->whereHas('unitPrices',
            fn ($q) => $q->whereColumn('item_unit.left_stock', '<=', 'items.low_stock_alert'));
    }

    public static function lowStockRows(int $limit = 9): array
    {
        $rows = ItemUnit::with('item', 'unit')->whereHas('item', fn ($q) => $q->whereNotNull('low_stock_alert'))
            ->get()->filter(fn ($r) => $r->left_stock <= $r->item->low_stock_alert)
            ->map(fn ($r) => (object) ['name' => $r->item->name . ' / ' . $r->unit->name,
                'code' => $r->item->code, 'left_stock' => $r->left_stock, 'low_stock_alert' => $r->item->low_stock_alert])
            ->sortBy('left_stock')->values();
        return ['count' => $rows->count(), 'rows' => $rows->take($limit)->all()];
    }

    public static function findByScan(string $code): ?self
    {
        $code = trim($code);
        return $code === '' ? null : (static::where('barcode', $code)->first() ?? static::where('code', $code)->first());
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function owner()
    {
        return $this->belongsTo(Owner::class);
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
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
