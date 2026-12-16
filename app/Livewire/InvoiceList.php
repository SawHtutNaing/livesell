<?php

namespace App\Livewire;

use App\Support\LoyaltyPoints;
use App\Support\Permissions;
use App\Support\Stock;
use Illuminate\Support\Facades\Storage;
use App\Models\Invoice;
use App\Models\Shop;
use App\Models\Township;
use Livewire\Component;
use Livewire\WithPagination;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\InvoicesExport;
use App\Models\Item;
use App\Models\Setting; // Add this line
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
    public ?int $township_id = null;
    public string $itemCode = '';

    #[On('printInvoice')]
    public function prepareInvoicePrint($invoiceId)
    {
        $invoice = Invoice::with(['seller', 'items.item', 'items.variant', 'items.unit', 'delivery', 'shop', 'township', 'paymentType', 'payments.paymentType', 'originalInvoice'])->findOrFail($invoiceId); // Eager load delivery
        $settings = Setting::firstOrCreate([]); // Retrieve settings

        $invoiceData = [
            'invoice_number' => $invoice->invoice_number,
            'invoice_type' => ucfirst($invoice->invoice_type),
            'buyer_name' => $invoice->buyer_name ?: ($invoice->buyer_phone ?: __('Walk-in')),
            'buyer_phone' => $invoice->buyer_phone,
            'seller' => $invoice->seller->name,
            'buyer_address' => $invoice->buyer_address,

            'date' => $invoice->created_at->format('d M Y, h:i A'),
            'items' => $invoice->items->map(function ($item) {

                return [
                    'name' => trim($item->item->name . ($item->variant?->label ? ' (' . $item->variant->label . ')' : '')),
                    'unit' => $item->unit->name ?? null,
                    'qty' => $item->quantity,
                    'price' => $item->each_price, // Use invoice item's each_price
                    'total' => $item->quantity * $item->each_price,
                ];
            })->toArray(),
            'subtotal' => $invoice->total_price,
            'discount' => $invoice->discount ?? 0,
            'tax' => $invoice->tax_amount ?? 0,
            'total' => $invoice->net_total,
            'remark' => $invoice->remark ?? '',
            'currency' => $settings->currency ?? 'MMK', // Add currency to invoiceData
            'delivery_name' => $invoice->delivery->name ?? null, // Add delivery name
            'delivery_cost' => $invoice->delivery_cost ?? 0, // Add delivery cost
            'shop_name' => $invoice->shop->name ?? null,
            'shop_phone' => $invoice->shop->phone ?? null,
            'shop_address' => $invoice->shop->address ?? null,
            'shop_title' => $settings->shop_name_title_one,
            'shop_description' => $invoice->shop->description ?? null,
            'shop_thankyou_text' => $invoice->shop->thankyou_text ?? null, // Added this line
            'township_name' => $invoice->township->name ?? null,
            'payment_type' => $invoice->paymentType->name ?? null,
            'payments' => $invoice->payments->filter(fn ($payment) => (float) $payment->amount != 0)->map(fn ($payment) => [
                'name' => $payment->paymentType?->name ?? __('Not specified'),
                'amount' => (float) $payment->amount,
            ])->values()->all(),
            'is_refund' => $invoice->invoice_type === 'return',
            'original_invoice_number' => $invoice->originalInvoice->invoice_number ?? null,
            // Same-origin URL, so the receipt canvas can draw it and still be exported/printed
            'logo_url' => $settings->logo ? Storage::url($settings->logo) : null,
            'logo_print_mode' => $settings->logo_print_mode ?: 'bold',
            'logo_size' => $settings->logo_size ?: 'medium',
            // Lines the shop chose to show or hide (Settings > Receipt)
            'show' => $settings->receiptFields(),
            // Credit sale: what is paid so far and still owed
            'paid_amount' => (float) $invoice->paid_amount,
            'balance' => $invoice->balance(),
            'due_date' => $invoice->due_date?->format('d M Y'),
            // Loyalty points on this invoice, and the customer's balance right after it
            'points_earned' => (int) $invoice->points_earned,
            'points_used' => (int) $invoice->points_used,
            'points_balance' => $invoice->pointLogs()->whereIn('type', ['earn', 'redeem'])->latest('id')->value('balance_after'),
        ];


        $this->dispatch('invoice-data-ready', $invoiceData);
    }

    public function render()
    {
        $invoices = Invoice::with('seller', 'delivery', 'shop', 'township', 'paymentType', 'payments.paymentType', 'originalInvoice')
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
            ->when($this->township_id, function ($query) {
                $query->where('township_id', $this->township_id);
            })
            ->when($this->itemCode, function ($query) {
    $query->whereHas('items.item', function ($q) {
        $q->where('code', 'like', "%{$this->itemCode}%");
    });
})
            ->latest()
            ->paginate(10);

        $shops = Shop::all();
        $townships = Township::all();

        return view('livewire.invoice-list', [
            'invoices' => $invoices,
            'shops' => $shops,
            'townships' => $townships,
        ]);
    }

    public $invoiceIdToDelete;

    /**
     * "Clean all invoices": shop admins only, and they must type DELETE to confirm.
     */
    public function cleanAll(): void
    {
        Permissions::authorize('invoices.delete');
        abort_unless(\Illuminate\Support\Facades\Gate::allows('manage-users'), 403);

        $count = Invoice::count();
        if ($count === 0) {
            $this->dispatch('swal:message', ['icon' => 'info', 'title' => __('There are no sales to clean.')]);
            return;
        }

        $this->dispatch('swal:confirm', [
            'title' => __('Delete ALL :n sales?', ['n' => number_format($count)]),
            'text' => __('Every sale and refund, their payments, loyalty points and the sale log are deleted. Sold items go back into stock. This cannot be undone.'),
            'icon' => 'warning',
            'confirmButtonText' => __('Yes, delete everything'),
            'requireText' => 'DELETE',
            'inputLabel' => __('Type DELETE to confirm'),
            'onConfirm' => 'cleanAllInvoicesConfirmed',
        ]);
    }

    #[On('cleanAllInvoicesConfirmed')]
    public function cleanAllConfirmed(): void
    {
        Permissions::authorize('invoices.delete');
        abort_unless(\Illuminate\Support\Facades\Gate::allows('manage-users'), 403);

        $done = \App\Support\InvoiceCleaner::wipeAll();
        $this->resetPage();

        $this->dispatch('swal:message', [
            'icon' => 'success',
            'title' => __('All sales deleted.'),
            'text' => __(':invoices sales and :refunds refunds deleted; stock put back for :items items.', [
                'invoices' => number_format($done['invoices']),
                'refunds' => number_format($done['refunds']),
                'items' => number_format($done['items_restocked']),
            ]),
            'timer' => 6000,
        ]);
    }

    public function delete(Invoice $invoice): void
    {
        Permissions::authorize('invoices.delete');
        $this->dispatch('swal:confirm', [
            'title' => __('Are you sure?'),
            'text' => __('You will not be able to recover this sale!'),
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
                'title' => __('This sale has refunds. Delete its refunds first.'),
            ]);
            return;
        }

        DB::transaction(function () use ($invoice) {
            foreach ($invoice->items as $invoiceItem) {
                if ($invoice->invoice_type === 'sell') {
                    // Undo the sale: the items go back into stock
                    Stock::move($invoiceItem->item_id, $invoiceItem->item_variant_id, (int) $invoiceItem->quantity);
                } elseif ($invoice->restocked) {
                    // Undo a refund that had put the items back into stock
                    Stock::move($invoiceItem->item_id, $invoiceItem->item_variant_id, -(int) $invoiceItem->quantity);
                }
            }

            // Take back the points this invoice gave, give back the points it used
            LoyaltyPoints::reverseInvoice($invoice);

            $invoice->items()->delete();
            $invoice->delete();
        });

        $this->dispatch('swal:message', [
            'icon' => 'success',
            'title' => __('Sale deleted successfully!'),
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

            // Generate invoice number
            $generatedInvoiceNumber = 'DD' . str_pad($newInvoice->id, 6, '0', STR_PAD_LEFT);
            $newInvoice->update(['invoice_number' => $generatedInvoiceNumber]);

            $this->dispatch('swal:message', [
                'icon' => 'success',
                'title' => __('Sale copied successfully!'),
            ]);
        }
    });
}
}
