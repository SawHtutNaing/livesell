<?php

namespace App\Exports;

use App\Models\Item;
use App\Support\ItemSizes;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;

class ItemsExport implements FromCollection, WithHeadings
{
    protected $search;
    protected $startDate;
    protected $endDate;

    public function __construct($search, $startDate, $endDate, protected $lowStockOnly = false, protected string $supplierFilter = '', protected ?int $categoryId = null)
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
        $retailId = ItemSizes::priceUnits()->firstWhere('level', 'retail')?->id;

        return Item::with('supplier', 'units')
            ->forItemList($this->search, $this->startDate, $this->endDate, $this->lowStockOnly, $this->supplierFilter, $this->categoryId)
            ->latest()->latest('id')->get()
            ->map(function ($item) use ($retailId) {
                $retail = $item->units->firstWhere('id', $retailId);

                return [
                    'ID' => $item->id,
                    'Name' => $item->name,
                    'Code' => $item->code,
                    'Supplier' => $item->is_service ? '' : $item->supplierLabel(),
                    'Input Date' => $item->input_date ? $item->input_date->format('Y-m-d') : '',
                    'Quantity' => $item->quantity,
                    'Left Stock' => $item->left_stock,
                    'Unit' => $retail?->name,
                    'Buy Price' => $item->each_price,
                    'Total Cost Price' => $item->total_cost_price,
                    'Sell Price' => $retail?->pivot->price,
                    'Created At' => $item->created_at->format('Y-m-d H:i:s'),
                    'Updated At' => $item->updated_at->format('Y-m-d H:i:s'),
                ];
            });
    }

    /**
     * @return array
     */
    public function headings(): array
    {
        return [
            'ID',
            'Name',
            'Code',
            'Supplier',
            'Input Date',
            'Quantity',
            'Left Stock',
            'Unit',
            'Buy Price',
            'Total Cost Price',
            'Sell Price',
            'Created At',
            'Updated At',
        ];
    }
}
