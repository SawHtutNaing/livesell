<?php

namespace App\Livewire;

use App\Models\Invoice;
use Livewire\Component;
use Livewire\WithPagination;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;

#[Layout('layouts.app')]
class InvoiceList extends Component
{
    use WithPagination;

    public string $search = '';

    #[On('printInvoice')]
    public function prepareInvoicePrint($invoiceId)
    {
        $invoice = Invoice::with(['seller', 'items.product'])->findOrFail($invoiceId);

        $invoiceData = [
            'invoice_number' => $invoice->invoice_number,
            'invoice_type' => ucfirst($invoice->invoice_type),
            'buyer_name' => $invoice->buyer_name,
            'buyer_phone' => $invoice->buyer_phone ?? 'N/A',
            'seller' => $invoice->seller->name,
            'date' => $invoice->created_at->format('M d, Y H:i A'),
            'items' => $invoice->items->map(function ($item) {
                return [
                    'name' => $item->product->name,
                    'qty' => $item->quantity,
                    'price' => $item->unit_price,
                    'total' => $item->quantity * $item->unit_price,
                ];
            })->toArray(),
            'subtotal' => $invoice->sub_total,
            'discount' => $invoice->discount_amount ?? 0,
            'tax' => $invoice->tax_amount ?? 0,
            'total' => $invoice->net_total,
        ];

        $this->dispatch('invoice-data-ready', $invoiceData);
    }

    public function render()
    {
        $invoices = Invoice::with('seller')
            ->where('invoice_number', 'like', "%{$this->search}%")
            ->orWhere('buyer_name', 'like', "%{$this->search}%")
            ->latest()
            ->paginate(10);

        return view('livewire.invoice-list', [
            'invoices' => $invoices
        ]);
    }
}
