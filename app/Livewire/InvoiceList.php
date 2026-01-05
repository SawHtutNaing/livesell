<?php

namespace App\Livewire;

use App\Models\Invoice;
use Livewire\Component;
use Livewire\WithPagination;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\InvoicesExport;

#[Layout('layouts.app')]
class InvoiceList extends Component
{
    use WithPagination;

    public string $search = '';
    public string $startDate = '';
    public string $endDate = '';

    #[On('printInvoice')]
    public function prepareInvoicePrint($invoiceId)
    {
        $invoice = Invoice::with(['seller', 'items'])->findOrFail($invoiceId);

        $invoiceData = [
            'invoice_number' => $invoice->invoice_number,
            'invoice_type' => ucfirst($invoice->invoice_type),
            'buyer_name' => $invoice->buyer_name,
            'buyer_phone' => $invoice->buyer_phone ?? 'N/A',
            'seller' => $invoice->seller->name,
            'date' => $invoice->created_at->format('M d, Y H:i A'),
            'items' => $invoice->items->map(function ($item) {

                return [
                    'name' => $item->item->name,
                    'qty' => $item->quantity,
                    'price' => $item->item->each_price,
                    'total' => $item->quantity * $item->item->each_price,
                ];
            })->toArray(),
            'subtotal' => $invoice->total_price,
            'discount' => $invoice->discount ?? 0,
            'tax' => $invoice->tax_amount ?? 0,
            'total' => $invoice->net_total,
            'remark' => $invoice->remark ?? '',
        ];


        $this->dispatch('invoice-data-ready', $invoiceData);
    }

    public function render()
    {
        $invoices = Invoice::with('seller')
            ->where(function ($query) {
                $query->where('invoice_number', 'like', "%{$this->search}%")
                      ->orWhere('buyer_name', 'like', "%{$this->search}%");
            })
            ->when($this->startDate && $this->endDate, function ($query) {
                $query->whereBetween('created_at', [$this->startDate, $this->endDate]);
            })
            ->latest()
            ->paginate(10);

        return view('livewire.invoice-list', [
            'invoices' => $invoices
        ]);
    }

    public function delete(Invoice $invoice): void
    {
        // Restore item quantities to stock
        foreach ($invoice->items as $invoiceItem) {
            $item = Item::find($invoiceItem->item_id);
            if ($item) {
                $item->increment('left_stock', $invoiceItem->quantity);
            }
        }

        $invoice->items()->delete(); // Delete associated invoice items
        $invoice->delete();
        session()->flash('success', 'Invoice deleted successfully.');
    }

    public function edit(Invoice $invoice)
    {
        return redirect()->route('invoices.edit', $invoice);
    }

    public function export()
    {
        return Excel::download(new InvoicesExport($this->search, $this->startDate, $this->endDate), 'invoices.xlsx');
    }
}
