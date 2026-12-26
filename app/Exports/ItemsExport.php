<?php

namespace App\Exports;

use App\Models\Item;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;

class ItemsExport implements FromCollection, WithHeadings
{
    protected $search;
    protected $startDate;
    protected $endDate;

    public function __construct($search, $startDate, $endDate)
    {
        $this->search = $search;
        $this->startDate = $startDate;
        $this->endDate = $endDate;
    }

    /**
    * @return \Illuminate\Support\Collection
    */
    public function collection()
    {
        return \App\Support\Inventory::query()->with('category')
            ->where(fn ($q) => $q->where('items.name', 'like', "%{$this->search}%")->orWhere('items.code', 'like', "%{$this->search}%"))
            ->when($this->startDate && $this->endDate, fn ($q) => $q->whereBetween('items.input_date', [$this->startDate, $this->endDate]))
            ->get()->map(fn ($r) => [$r->id, $r->name, $r->code, $r->category?->name, $r->input_date?->format('Y-m-d'),
                $r->quantity, $r->left_stock, $r->unit_name, $r->each_price, $r->left_stock * $r->each_price,
                $r->retail_price, $r->medium_price, $r->wholesale_price, $r->special_price]);
    }

    /**
     * @return array
     */
    public function headings(): array
    {
        return ['ID', 'Name', 'Code', 'Category', 'Input Date', 'Quantity', 'Left Stock', 'Unit', 'Buy price', 'Stock value', ...array_values(\App\Support\ItemSizes::LEVELS)];
    }
}
