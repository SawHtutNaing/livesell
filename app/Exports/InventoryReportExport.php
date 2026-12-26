<?php

namespace App\Exports;

use App\Models\Item;
use App\Support\ItemSizes;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;

class InventoryReportExport implements FromCollection, WithHeadings
{
    protected $filterDate;
    protected $filterQuantity;
    protected $filterQuantityOperator;
    protected $search;

    public function __construct($filterDate, $filterQuantity, $filterQuantityOperator, $search, protected $categoryId = null, protected string $supplierFilter = '')
    {
        $this->filterDate = $filterDate;
        $this->filterQuantity = $filterQuantity;
        $this->filterQuantityOperator = $filterQuantityOperator;
        $this->search = $search;
    }

    /**
    * @return \Illuminate\Support\Collection
    */
    public function collection()
    {
        $retailId = ItemSizes::priceUnits()->firstWhere('level', 'retail')?->id;

        return Item::with('supplier', 'units')
            ->forInventory($this->filterDate, $this->filterQuantity, $this->filterQuantityOperator,
                $this->search, $this->categoryId, $this->supplierFilter)
            ->latest()->get()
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
            'Buy Price',
            'Total Cost Price',
            'Sell Price',
            'Created At',
            'Updated At',
        ];
    }
}
