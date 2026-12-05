<?php

namespace App\Livewire;

use App\Support\LoyaltyPoints;
use App\Support\InvoiceNumbers;
use App\Support\InvoiceReceipt;
use App\Support\Permissions;
use App\Support\Stock;
use App\Models\Invoice;
use App\Models\Shop;
use Livewire\Component;
use Livewire\WithPagination;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\InvoicesExport;
use App\Models\Item;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

#[Layout('layouts.app')]
class InvoiceList extends Component
{
    use WithPagination;

    public string $search = '';
    public string $startDate = '';
    public string $endDate = '';
    public ?int $shop_id = null;
    public ?string $order_status = null;
    public string $paymentStatus = ''; // '' | credit (still owed)
    public string $itemCode = '';

    #[On('printInvoice')]
    public function prepareInvoicePrint($invoiceId)
    {
        Permissions::authorize('invoices.list');
        $invoice = Invoice::findOrFail($invoiceId);
        $invoiceData = InvoiceReceipt::data($invoice);

        $this->dispatch('invoice-data-ready', $invoiceData);
    }

    public function render()
    {
        $invoices = Invoice::with('seller', 'delivery', 'shop', 'township', 'paymentType', 'originalInvoice')
            ->withCount('refunds')
            ->withSum('refunds', 'net_total') // Eager load delivery
            ->where(function ($query) {
                $query->where('invoice_number', 'like', "%{$this->search}%")
                      ->orWhere('buyer_name', 'like', "%{$this->search}%");
            })
            ->when($this->startDate && $this->endDate, function ($query) {
                $endDate = Carbon::parse($this->endDate)->endOfDay();
                $query->whereBetween('created_at', [$this->startDate, $endDate]);
            })
            ->when($this->shop_id, function ($query) {
                $query->where('shop_id', $this->shop_id);
            })
            ->when($this->paymentStatus === 'credit', fn ($query) => $query->outstanding())
            ->when($this->order_status, function ($query) {
                $query->where('order_status', $this->order_status);
            })
            ->when($this->itemCode, function ($query) {
    $query->whereHas('items.item', function ($q) {
        $q->where('code', 'like', "%{$this->itemCode}%");
    });
})
            ->latest()
            ->paginate(10);

        $shops = Shop::all();

        return view('livewire.invoice-list', [
            'invoices' => $invoices,
            'shops' => $shops,
        ]);
    }

    public $invoiceIdToDelete;

    public function delete(Invoice $invoice): void
    {
        Permissions::authorize('invoices.delete');
        $this->dispatch('swal:confirm', [
            'title' => __('Are you sure?'),
            'text' => __('You will not be able to recover this invoice!'),
            'icon' => 'warning',
            'confirmButtonText' => __('Yes, delete it!'),
            'onConfirm' => 'deleteInvoiceConfirmed', // This event will be dispatched if confirmed
        ]);
        $this->invoiceIdToDelete = $invoice->id;
    }

    #[On('deleteInvoiceConfirmed')]
    public function deleteInvoiceConfirmed(): void
    {
        Permissions::authorize('invoices.delete');
        $invoice = Invoice::findOrFail($this->invoiceIdToDelete);

        if ($invoice->invoice_type === 'sell' && $invoice->refunds()->exists()) {
            $this->dispatch('swal:message', [
                'icon' => 'error',
                'title' => __('This invoice has refunds. Delete its refunds first.'),
            ]);
            return;
        }

        DB::transaction(function () use ($invoice) {
            $invoice = Invoice::lockForUpdate()->find($invoice->id);
            if (! $invoice) { return; }
            if ($invoice->invoice_type === 'sell' && $invoice->refunds()->exists()) {
                throw \Illuminate\Validation\ValidationException::withMessages(['invoice' => __('This invoice has refunds. Delete its refunds first.')]);
            }
            foreach ($invoice->items as $invoiceItem) {
                if ($invoice->invoice_type === 'sell') {
                    // Undo the sale: the items go back into stock
                    Stock::move($invoiceItem->item_id, $invoiceItem->unit_id, (int) $invoiceItem->quantity);
                } elseif ($invoice->restocked) {
                    // Undo a refund that had put the items back into stock
                    Stock::move($invoiceItem->item_id, $invoiceItem->unit_id, -(int) $invoiceItem->quantity);
                }
            }

            // Take back the points this invoice gave, give back the points it used
            LoyaltyPoints::reverseInvoice($invoice);

            $invoice->items()->delete();
            $invoice->delete();
        });

        $this->dispatch('swal:message', [
            'icon' => 'success',
            'title' => __('Invoice deleted successfully!'),
        ]);
    }

    public function edit(Invoice $invoice)
    {
        Permissions::authorize('invoices.edit');
        return redirect()->route('invoices.edit', $invoice);
    }

    public function export()
    {
        return Excel::download(new InvoicesExport($this->search, $this->startDate, $this->endDate), 'invoices.xlsx');
    }
    public function copyInvoice($invoiceId)
{
        Permissions::authorize('invoices.create');
    DB::transaction(function () use ($invoiceId) {
        $originalInvoice = Invoice::find($invoiceId);

        if ($originalInvoice) {
            $newInvoice = Invoice::create([
                'invoice_type' => $originalInvoice->invoice_type,
                'buyer_name' => $originalInvoice->buyer_name,
                'buyer_phone' => $originalInvoice->buyer_phone,
                'buyer_address' => $originalInvoice->buyer_address,
                'seller_id' => Auth::id(),
                'total_price' => 0,
                'discount' => $originalInvoice->discount,
                'net_total' => 0,
                'remark' => $originalInvoice->remark,
                'delivery_id' => $originalInvoice->delivery_id,
                'delivery_cost' => $originalInvoice->delivery_cost,
                'shop_id' => $originalInvoice->shop_id,
                'order_status' => 'pending',
                'transition_id' => $originalInvoice->transition_id,
                'payment_type_id' => $originalInvoice->payment_type_id,
                'township_id' => $originalInvoice->township_id,
                'original_invoice_id' => $originalInvoice->original_invoice_id,
            ]);

            InvoiceNumbers::assign($newInvoice);

            $this->dispatch('swal:message', [
                'icon' => 'success',
                'title' => __('Invoice copied successfully!'),
            ]);
        }
    });
}
}
