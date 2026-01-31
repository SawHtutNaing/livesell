<?php

namespace App\Livewire;

use App\Models\Item;
use App\Models\Unit;
use App\Models\Invoice;
use App\Models\Delivery; // Import Delivery model
use App\Models\Shop;
use App\Models\Township; // Import Township model
use Livewire\Component;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Authorize;
use Livewire\Attributes\Validate; // Import Validate attribute

#[Authorize('manage-invoices')]
#[Layout('layouts.app')]
class InvoiceCreate extends Component
{
    // Invoice header
    public string $invoice_number = '';
    public string $buyer_name = '';
    public string $buyer_phone = '';
    public string $buyer_address = '';
    public float $discount = 0;
    public string $remark = '';
    public ?int $shop_id = null;
    public string $order_status = 'pending';
    public ?string $transition_id = null;
    public ?int $township_id = null;
    
    // Delivery fields
    #[Validate('nullable|exists:deliveries,id')]
    public ?int $delivery_id = null;
    #[Validate('nullable|numeric|min:0')]
    public ?float $delivery_cost = null;

    // Invoice items
    public array $invoiceItems = [];

    // Totals
    public float $total_price = 0;
    public float $net_total = 0;

    public function mount()
    {
        $this->addItem();
    }

    public function render()
    {
        $this->calculateTotals();
        $deliveries = Delivery::all(); // Fetch deliveries
        $shops = Shop::all();
        $townships = Township::all();
        return view('livewire.invoice-create', [
            'deliveries' => $deliveries,
            'shops' => $shops,
            'townships' => $townships,
        ]);
    }

    public function addItem()
    {
        $this->invoiceItems[] = [
            'item_id' => null,
            'unit_id' => null,
            'unit_name' => '',
            'quantity' => 1,
            'price' => 0,
            'total' => 0,
            'stock' => 0,
            'search' => '',
            'searchResults' => [],
        ];
    }

    public function removeItem($index)
    {
        unset($this->invoiceItems[$index]);
        $this->invoiceItems = array_values($this->invoiceItems);
    }
    
    public function updatedInvoiceItems($value, $key)
    {
        $parts = explode('.', $key);
        $index = $parts[0];
        $field = $parts[1];

        $itemData = &$this->invoiceItems[$index];

        if ($field === 'search' && strlen($itemData['search']) > 1) {
            $itemData['searchResults'] = Item::where('name', 'like', '%' . $itemData['search'] . '%')
                ->orWhere('code', 'like', '%' . $itemData['search'] . '%')
                ->where('left_stock', '>', 0)
                ->limit(5)
                ->get()
                ->toArray();
        }

        if ($field === 'item_id' && $itemData['item_id']) {
            $item = Item::with('unit')->find($itemData['item_id']);
            if ($item) {
                $itemData['unit_id'] = $item->unit_id;
                $itemData['unit_name'] = $item->unit->name;
                $itemData['price'] = $item->sell_price;
                $itemData['stock'] = $item->left_stock;
                $itemData['search'] = $item->name;
                $itemData['searchResults'] = [];
            }
        }
        
        $itemData['total'] = (int)$itemData['quantity'] * (float)$itemData['price'];
        $this->calculateTotals();
    }

    public function calculateTotals()
    {
        $this->total_price = array_sum(array_column($this->invoiceItems, 'total'));
        $this->net_total = $this->total_price - (float)$this->discount + (float)$this->delivery_cost;
    }

    public function save()
    {
        $this->validate([
            'buyer_name' => 'required|string|max:255',
            'buyer_phone' => 'required|string|max:20',
            'buyer_address' => 'nullable|string',
            'discount' => 'required|numeric|min:0',
            'delivery_id' => 'nullable|exists:deliveries,id',
            'delivery_cost' => 'nullable|numeric|min:0',
            'shop_id' => 'required|exists:shops,id',
            'order_status' => 'required|in:pending,completed',
            'transition_id' => 'nullable|string|max:255',
            'township_id' => 'required|exists:townships,id',
            'invoiceItems' => 'required|array|min:1',
            'invoiceItems.*.item_id' => 'required|exists:items,id',
            'invoiceItems.*.quantity' => 'required|integer|min:1',
        ]);

        // Stock validation
        foreach ($this->invoiceItems as $formItem) {
            $item = Item::find($formItem['item_id']);
            if ($item->left_stock < $formItem['quantity']) {
                $this->addError('invoiceItems.'.$loop->index.'.quantity', 'Not enough stock. Available: ' . $item->left_stock);
                return;
            }
        }

        DB::transaction(function () {
            $invoice = Invoice::create([
                'invoice_type' => 'sell',
                'buyer_name' => $this->buyer_name,
                'buyer_phone' => $this->buyer_phone,
                'buyer_address' => $this->buyer_address,
                'seller_id' => Auth::id(),
                'total_price' => $this->total_price,
                'discount' => $this->discount,
                'net_total' => $this->net_total,
                'remark' => $this->remark,
                'delivery_id' => $this->delivery_id,
                'delivery_cost' => $this->delivery_cost,
                'shop_id' => $this->shop_id,
                'order_status' => $this->order_status,
                'transition_id' => $this->transition_id,
                'township_id' => $this->township_id,
            ]);

            // Generate invoice number based on invoice ID
            $generatedInvoiceNumber = 'DD' . str_pad($invoice->id, 6, '0', STR_PAD_LEFT);
            $invoice->update(['invoice_number' => $generatedInvoiceNumber]);

            foreach ($this->invoiceItems as $formItem) {
                $invoice->items()->create([
                    'item_id' => $formItem['item_id'],
                    'quantity' => $formItem['quantity'],
                    'unit_id' => $formItem['unit_id'],
                    'each_price' => $formItem['price'],
                ]);

                // Decrease stock
                $item = Item::find($formItem['item_id']);
                $item->decrement('left_stock', $formItem['quantity']);
            }
        });

        session()->flash('success', 'Sell invoice created successfully.');
        return redirect()->route('invoices.list');
    }
}