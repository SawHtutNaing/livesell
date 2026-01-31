<?php

namespace App\Exports;

use App\Models\Item;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;

class InventoryReportExport implements FromCollection, WithHeadings
{
    protected $filterDate;
    protected $filterQuantity;
    protected $filterQuantityOperator;
    protected $search;

    public function __construct($filterDate, $filterQuantity, $filterQuantityOperator, $search)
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
        return Item::query()
            ->where(function ($query) {
                $query->where('left_stock', $this->filterQuantityOperator, $this->filterQuantity)
                      ->whereDate('input_date', '<=', $this->filterDate);
                if (!empty($this->search)) {
                    $query->where(function ($q) {
                        $q->where('name', 'like', "%{$this->search}%")
                          ->orWhere('code', 'like', "%{$this->search}%");
                    });
                }
            })
            ->get()
            ->map(function ($item) {
                return [
                    'ID' => $item->id,
                    'Name' => $item->name,
                    'Code' => $item->code,
                    'Input Date' => $item->input_date ? $item->input_date->format('Y-m-d') : '',
                    'Quantity' => $item->quantity,
                    'Left Stock' => $item->left_stock,
                    'Original Price' => $item->each_price,
                    'Total Cost Price' => $item->total_cost_price,
                    'Sell Price' => $item->sell_price,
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
            'Input Date',
            'Quantity',
            'Left Stock',
            'Original Price',
            'Total Cost Price',
            'Sell Price',
            'Created At',
            'Updated At',
        ];
    }
}
