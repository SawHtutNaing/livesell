<?php

namespace App\Exports;

use App\Models\Invoice;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;

class InvoicesExport implements FromCollection, WithHeadings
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
        return Invoice::with('seller', 'paymentType')
            ->where(function ($query) {
                $query->where('invoice_number', 'like', "%{$this->search}%")
                      ->orWhere('buyer_name', 'like', "%{$this->search}%");
            })
            ->when($this->startDate && $this->endDate, function ($query) {
                $query->whereBetween('created_at', [$this->startDate, $this->endDate]);
            })
            ->get()
            ->map(function ($invoice) {
                return [
                    'ID' => $invoice->id,
                    'Invoice Number' => $invoice->invoice_number,
                    'Invoice Type' => ucfirst($invoice->invoice_type),
                    'CustomerName' => $invoice->buyer_name,
                    'CustomerPhone' => $invoice->buyer_phone,
                    'Total Price' => $invoice->total_price,
                    'Discount' => $invoice->discount,
                    'Tax Amount' => $invoice->tax_amount,
                    'Net Total' => $invoice->net_total,
                    'Payment Method' => $invoice->paymentType->name ?? '',
                    'Paid Amount' => $invoice->paid_amount,
                    'Change Amount' => $invoice->change_amount,
                    'Seller' => $invoice->seller->name,
                    'Created At' => $invoice->created_at->format('Y-m-d H:i:s'),
                    'Updated At' => $invoice->updated_at->format('Y-m-d H:i:s'),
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
            'Invoice Number',
            'Invoice Type',
            'CustomerName',
            'CustomerPhone',
            'Total Price',
            'Discount',
            'Tax Amount',
            'Net Total',
            'Payment Method',
            'Paid Amount',
            'Change Amount',
            'Seller',
            'Created At',
            'Updated At',
        ];
    }
}
