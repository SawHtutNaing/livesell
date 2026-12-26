<?php
namespace App\Exports;

use App\Support\Inventory;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;

class InventoryReportExport implements FromCollection, WithHeadings
{
    public function __construct(private $date = null, private $quantity = 0, private $operator = '>', private $search = '', private $owner = null, private $category = null) {}

    public function collection()
    {
        return Inventory::query()
            ->where('item_unit.left_stock', in_array($this->operator, ['>', '>=', '=', '<', '<=']) ? $this->operator : '>', (int) $this->quantity)
            ->when($this->date, fn ($q) => $q->whereDate('items.input_date', '>=', $this->date))
            ->when($this->search !== '', fn ($q) => $q->where(fn ($q) => $q->where('items.name', 'like', "%{$this->search}%")->orWhere('items.code', 'like', "%{$this->search}%")))
            ->when($this->owner, fn ($q) => $q->where('items.owner_id', $this->owner))
            ->when($this->category, fn ($q) => $q->where('items.category_id', $this->category))
            ->get()->map(fn ($r) => [$r->name, $r->code, $r->unit_name, $r->quantity, $r->left_stock,
                $r->each_price, round($r->left_stock * $r->each_price, 2), $r->retail_price, $r->medium_price, $r->wholesale_price, $r->special_price]);
    }

    public function headings(): array
    {
        return ['Name', 'Code', 'Unit', 'Quantity', 'Left Stock', 'Buy price', 'Stock value', ...array_values(\App\Support\ItemSizes::LEVELS)];
    }
}
