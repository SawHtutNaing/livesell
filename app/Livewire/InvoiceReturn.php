<?php

namespace App\Livewire;

use App\Models\Item;
use App\Models\Invoice;
use Livewire\Component;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;

#[Layout('layouts.app')]
class InvoiceReturn extends Component
{
    // Search and selection
    public string $invoiceSearch = '';
    public $foundInvoices = [];
    public ?Invoice $originalInvoice = null;

    // Invoice header
    public string $invoice_number = '';
    public float $discount = 0;
    public string $remark = '';
    public float $lost_amount = 0;

    // Invoice items
    public array $returnItems = [];

    // Totals
    public float $total_price = 0;
    public float $net_total = 0;

    public function mount()
    {
        $this->invoice_number = 'RTN-' . time();
    }

    public function render()
    {
        $this->calculateTotals();
        return view('livewire.invoice-return');
    }

    public function searchInvoice()
    {
        if (strlen($this->invoiceSearch) > 2) {
            $this->foundInvoices = Invoice::with('items.item.unit')
                ->where('invoice_number', 'like', '%' . $this->invoiceSearch . '%')
                ->where('invoice_type', 'sell') // Only allow returning against sell invoices
                ->limit(10)
                ->get();
        } else {
            $this->foundInvoices = [];
        }
    }

    public function selectInvoice(Invoice $invoice)
    {
        $this->originalInvoice = $invoice;
        $this->foundInvoices = []; // Clear search results
        $this->invoiceSearch = $invoice->invoice_number;

        foreach ($invoice->items as $invoiceItem) {
            $this->returnItems[] = [
                'invoice_item_id' => $invoiceItem->id,
                'item_id' => $invoiceItem->item_id,
                'item_name' => $invoiceItem->item->name,
                'unit_id' => $invoiceItem->unit_id,
                'unit_name' => $invoiceItem->item->unit->name,
                'original_quantity' => $invoiceItem->quantity,
                'return_quantity' => 0,
                'price' => $invoiceItem->item->sell_price, // Use current sell price for return value
                'total' => 0,
            ];
        }
    }

    public function updatedReturnItems($value, $key)
    {
        $parts = explode('.', $key);
        $index = $parts[0];

        $itemData = &$this->returnItems[$index];

        // Ensure return quantity does not exceed original quantity
        if ((int)$itemData['return_quantity'] > (int)$itemData['original_quantity']) {
            $itemData['return_quantity'] = (int)$itemData['original_quantity'];
        }
        if ((int)$itemData['return_quantity'] < 0) {
            $itemData['return_quantity'] = 0;
        }

        $itemData['total'] = (int)$itemData['return_quantity'] * (float)$itemData['price'];
        $this->calculateTotals();
    }


    public function calculateTotals()
    {
        $this->total_price = array_sum(array_column($this->returnItems, 'total'));
        $this->net_total = $this->total_price - (float)$this->discount - (float)$this->lost_amount;
    }

    public function save()
    {
        if (!$this->originalInvoice) {
            $this->addError('invoiceSearch', 'You must select an original invoice.');
            return;
        }

        $this->validate([
            'discount' => 'required|numeric|min:0',
            'lost_amount' => 'required|numeric|min:0',
            'returnItems' => 'required|array|min:1',
            'returnItems.*.return_quantity' => 'required|integer|min:0',
        ]);

        $itemsToReturn = array_filter($this->returnItems, fn($item) => $item['return_quantity'] > 0);

        if (empty($itemsToReturn)) {
            $this->addError('returnItems', 'You must specify a return quantity for at least one item.');
            return;
        }

        DB::transaction(function () use ($itemsToReturn) {
            $returnInvoice = Invoice::create([
                'invoice_number' => $this->invoice_number,
                'invoice_type' => 'return',
                'buyer_name' => $this->originalInvoice->buyer_name,
                'buyer_phone' => $this->originalInvoice->buyer_phone,
                'buyer_address' => $this->originalInvoice->buyer_address,
                'seller_id' => $this->originalInvoice->seller_id,
                'receiver_id' => Auth::id(),
                'original_invoice_id' => $this->originalInvoice->id,
                'total_price' => $this->total_price,
                'discount' => $this->discount,
                'lost_amount' => $this->lost_amount,
                'net_total' => $this->net_total,
                'remark' => $this->remark,
                'received_date' => now()
            ]);

            foreach ($itemsToReturn as $formItem) {
                $returnInvoice->items()->create([
                    'item_id' => $formItem['item_id'],
                    'each_price' => 0,
                    'quantity' => $formItem['return_quantity'],
                    'unit_id' => $formItem['unit_id'],
                ]);

                // Increase stock
                $item = Item::find($formItem['item_id']);
                $item->increment('left_stock', $formItem['return_quantity']);
            }
        });

        $this->dispatch('swal:message', [
            'icon' => 'success',
            'title' => 'Return invoice created successfully!',
        ]);
        return redirect()->route('invoices.list');
    }
}
