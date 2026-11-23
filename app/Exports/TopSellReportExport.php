<?php

namespace App\Exports;

use App\Models\InvoiceItem;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;

class TopSellReportExport implements FromCollection, WithHeadings
{
    protected $startDate;
    protected $endDate;
    protected $limit;
    protected $search;

    public function __construct($startDate, $endDate, $limit, $search)
    {
        $this->startDate = $startDate;
        $this->endDate = $endDate;
        $this->limit = $limit;
        $this->search = $search;
    }

    /**
    * @return \Illuminate\Support\Collection
    */
        public function collection()
        {
            return InvoiceItem::query()
                ->join('invoices', 'invoice_items.invoice_id', '=', 'invoices.id')
                // Refunded pieces count as minus, so the total is what customers kept
                ->selectRaw("invoice_items.item_id, invoice_items.unit_id, sum(CASE WHEN invoices.invoice_type = 'return' THEN -1 ELSE 1 END * invoice_items.quantity) as total_quantity_sold")
                ->when($this->startDate, function ($query) {
                    $query->whereHas('invoice', function ($subQuery) {
                        $subQuery->whereDate('received_date', '>=', $this->startDate);
                    });
                })
                ->when($this->endDate, function ($query) {
                    $query->whereHas('invoice', function ($subQuery) {
                        $subQuery->whereDate('received_date', '<=', $this->endDate);
                    });
                })
                ->when($this->search, function ($query) {
                    $query->whereHas('item', function ($subQuery) {
                        $subQuery->where('name', 'like', "%{$this->search}%")
                                 ->orWhere('code', 'like', "%{$this->search}%");
                    });
                })
                ->groupBy('invoice_items.item_id', 'invoice_items.unit_id')
                ->orderByDesc('total_quantity_sold')
                ->with('item', 'unit')
                ->limit($this->limit)
                ->get()
                ->map(function ($item) {
                    return [
                        'Item ID' => $item->item->id,
                        'Item Name' => $item->item->name,
                        'Unit' => $item->unit?->name,
                        'Total Quantity Sold' => $item->total_quantity_sold,
                    ];
                });
        }

    /**
     * @return array
     */
    public function headings(): array
    {
        return [
            'Item ID',
            'Item Name',
            'Unit',
            'Total Quantity Sold',
        ];
    }
}
