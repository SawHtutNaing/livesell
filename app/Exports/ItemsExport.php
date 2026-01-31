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
        return Item::with('unit')
            ->where(function ($query) {
                $query->where('name', 'like', "%{$this->search}%")
                      ->orWhere('code', 'like', "%{$this->search}%");
            })
            ->when($this->startDate && $this->endDate, function ($query) {
                $query->whereBetween('input_date', [$this->startDate, $this->endDate]);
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
                    'Unit' => $item->unit->name,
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
            'Unit',
            'Original Price',
            'Total Cost Price',
            'Sell Price',
            'Created At',
            'Updated At',
        ];
    }
}
