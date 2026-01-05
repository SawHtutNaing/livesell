<?php

namespace App\Livewire;

use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Item;
use App\Models\Delivery; // Import Delivery model
use Livewire\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Authorize;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Validate;
use Illuminate\Validation\Rule;
use Carbon\Carbon;

#[Authorize('manage-invoices')]
#[Layout('layouts.app')]
class InvoiceEdit extends Component
{
    public Invoice $invoice;

    #[Validate('required|string|max:255')]
    public string $buyer_name = '';

    #[Validate('nullable|string|max:255')]
    public string $buyer_phone = '';

    #[Validate('nullable|string|max:255')]
    public string $buyer_address = '';

    #[Validate('required|date')]
    public string $received_date;

    #[Validate('nullable|string|max:255')]
    public string $remark = '';
    
    // Delivery fields
    #[Validate('nullable|exists:deliveries,id')]
    public ?int $delivery_id = null;
    #[Validate('nullable|numeric|min:0')]
    public ?float $delivery_cost = null;

    public string $invoice_type; // 'sell' or 'return'
    public array $invoiceItems = [];
    public float $total_price = 0;
    public float $discount = 0;
    public float $net_total = 0;

    protected $listeners = ['itemAdded' => 'addItem', 'itemUpdated' => 'updateItemQuantity', 'itemRemoved' => 'removeItem'];


    public function mount(Invoice $invoice)
    {
        $this->invoice = $invoice;
        $this->buyer_name = $invoice->buyer_name;
        $this->buyer_phone = $invoice->buyer_phone ?? '';
        $this->buyer_address = $invoice->buyer_address ?? '';
        $this->received_date = $invoice->received_date ? $invoice->received_date->format('Y-m-d') : Carbon::now()->format('Y-m-d');
        $this->remark = $invoice->remark ?? '';
        $this->invoice_type = $invoice->invoice_type;
        $this->discount = $invoice->discount;
        $this->delivery_id = $invoice->delivery_id;
        $this->delivery_cost = $invoice->delivery_cost;

        foreach ($invoice->items as $item) {
            $this->invoiceItems[] = [
                'item_id' => $item->item_id,
                'name' => $item->item->name,
                'code' => $item->item->code,
                'quantity' => $item->quantity,
                'each_price' => $item->each_price,
                'subtotal' => $item->quantity * $item->each_price,
            ];
        }

        $this->calculateTotals();
    }

    public function addItem($item_id)
    {
        $item = Item::find($item_id);
        if ($item) {
            // Check if item already exists in invoice
            foreach ($this->invoiceItems as $key => $invoiceItem) {
                if ($invoiceItem['item_id'] == $item_id) {
                    $this->invoiceItems[$key]['quantity']++;
                    $this->invoiceItems[$key]['subtotal'] = $this->invoiceItems[$key]['quantity'] * $this->invoiceItems[$key]['each_price'];
                    $this->calculateTotals();
                    return;
                }
            }

            $this->invoiceItems[] = [
                'item_id' => $item->id,
                'name' => $item->name,
                'code' => $item->code,
                'quantity' => 1,
                'each_price' => $item->sell_price,
                'subtotal' => $item->sell_price,
            ];
            $this->calculateTotals();
        }
    }

    public function updatedInvoiceItems($value, $key)
    {
        $parts = explode('.', $key);
        $index = $parts[0];
        $field = $parts[1];

        if (isset($this->invoiceItems[$index])) {
            $itemData = &$this->invoiceItems[$index];

            if ($field === 'quantity' || $field === 'each_price') {
                $itemData['subtotal'] = (int)$itemData['quantity'] * (float)$itemData['each_price'];
                $this->calculateTotals();
            }
        }
    }
    
    public function updatedDeliveryCost()
    {
        $this->calculateTotals();
    }


    public function removeItem($index)
    {
        unset($this->invoiceItems[$index]);
        $this->invoiceItems = array_values($this->invoiceItems);
        $this->calculateTotals();
    }


    public function calculateTotals()
    {
        $this->total_price = 0;
        foreach ($this->invoiceItems as $item) {
            $this->total_price += $item['subtotal'];
        }

        $this->net_total = $this->total_price - $this->discount + (float)$this->delivery_cost;
        if ($this->net_total < 0) {
            $this->net_total = 0;
        }
    }

    public function save()
    {
        $validatedData = $this->validate([
            'buyer_name' => 'required|string|max:255',
            'buyer_phone' => 'nullable|string|max:255',
            'buyer_address' => 'nullable|string|max:255',
            'received_date' => 'required|date',
            'remark' => 'nullable|string|max:255',
            'delivery_id' => 'nullable|exists:deliveries,id',
            'delivery_cost' => 'nullable|numeric|min:0',
            'invoiceItems' => 'required|array|min:1',
            'invoiceItems.*.item_id' => 'required|exists:items,id',
            'invoiceItems.*.quantity' => 'required|integer|min:1',
            'invoiceItems.*.each_price' => 'required|numeric|min:0',
        ]);

        // Stock validation
        foreach ($this->invoiceItems as $index => $formItem) {
            $item = Item::find($formItem['item_id']);
            $originalItem = $this->invoice->items->firstWhere('item_id', $formItem['item_id']);
            $originalQuantity = $originalItem ? $originalItem->quantity : 0;
            $quantityChange = $formItem['quantity'] - $originalQuantity;

            if ($quantityChange > 0 && $item->left_stock < $quantityChange) {
                $this->addError('invoiceItems.'.$index.'.quantity', 'Not enough stock. Available: ' . $item->left_stock);
                return;
            }
        }


        DB::transaction(function () use ($validatedData) {
            // Store original items before update
            $originalItems = $this->invoice->items()->get()->keyBy('item_id');

            $this->invoice->update([
                'buyer_name' => $this->buyer_name,
                'buyer_phone' => $this->buyer_phone,
                'buyer_address' => $this->buyer_address,
                'received_date' => $this->received_date,
                'remark' => $this->remark,
                'total_price' => $this->total_price,
                'discount' => $this->discount,
                'net_total' => $this->net_total,
                'delivery_id' => $this->delivery_id,
                'delivery_cost' => $this->delivery_cost,
            ]);

            $newItemIds = [];

            // Update items and stock
            foreach ($this->invoiceItems as $itemData) {
                $newItemIds[] = $itemData['item_id'];
                $item = Item::find($itemData['item_id']);
                $originalItem = $originalItems->get($itemData['item_id']);

                $quantityChange = $itemData['quantity'] - ($originalItem ? $originalItem->quantity : 0);

                // This will decrement if quantityChange is positive, and increment if negative
                $item->decrement('left_stock', $quantityChange);

                $this->invoice->items()->updateOrCreate(
                    ['item_id' => $itemData['item_id']],
                    [
                        'quantity' => $itemData['quantity'],
                        'each_price' => $itemData['each_price'],
                        'unit_id' => $item->unit_id,
                    ]
                );
            }
            
            // Find items that were removed
            $removedItems = $originalItems->whereNotIn('item_id', $newItemIds);
            foreach ($removedItems as $removedItem) {
                $item = Item::find($removedItem->item_id);
                // Return stock
                if($item) {
                    $item->increment('left_stock', $removedItem->quantity);
                }
                // Delete the item from invoice
                $removedItem->delete();
            }
        });

        session()->flash('success', 'Invoice updated successfully.');
        return redirect()->route('invoices.list');
    }

    public function render()
    {
        $deliveries = Delivery::all(); // Fetch deliveries
        return view('livewire.invoice-edit', [
            'deliveries' => $deliveries,
        ]);
    }
}
