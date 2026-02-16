<?php

namespace App\Livewire;

use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Item;
use App\Models\Delivery;
use App\Models\Shop;
use App\Models\Township;
use Livewire\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Authorize;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Validate;
use Illuminate\Validation\Rule;
use Carbon\Carbon;
use App\Models\Buyer;

#[Authorize('manage-invoices')]
#[Layout('layouts.app')]
class InvoiceEdit extends Component
{
    public Invoice $invoice;

    // Common fields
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





    public string $invoice_type;
    public float $total_price = 0;
    public float $discount = 0;
    public float $net_total = 0;

    public ?int $shop_id = null;
    public string $order_status = 'pending';
    public ?string $transition_id = null;
    public ?int $township_id = null;

    // Fields for 'sell' type
    #[Validate('nullable|exists:deliveries,id')]
    public ?int $delivery_id = null;
    #[Validate('nullable|numeric|min:0')]
    public ?float $delivery_cost = null;
    public array $invoiceItems = [];

    // Fields for 'return' type
    public ?Invoice $originalInvoice = null;
    public array $returnItems = [];
    public float $lost_amount = 0;
public array $buyerSearchResults = [];

public function updatedBuyerPhone()
{
    if (strlen($this->buyer_phone) > 2) {
        $this->buyerSearchResults = Buyer::where('phone', 'like', '%' . $this->buyer_phone . '%')
            ->limit(5)
            ->get()
            ->toArray();
    } else {
        $this->buyerSearchResults = [];
    }
}
public function selectBuyer($buyerId)
{
    $buyer = Buyer::find($buyerId);
    if ($buyer) {
        $this->buyer_name = $buyer->name;
        $this->buyer_phone = $buyer->phone;
        $this->buyer_address = $buyer->address;
        $this->buyerSearchResults = [];
    }
}


    protected $listeners = ['itemAdded' => 'addItem', 'itemUpdated' => 'updateItemQuantity', 'itemRemoved' => 'removeItem'];


    public function mount(Invoice $invoice)
    {
        $this->invoice = $invoice->load('items.item.unit', 'originalInvoice.items.item.unit');
        $this->invoice_type = $invoice->invoice_type;

        $this->buyer_name = $invoice->buyer_name;
        $this->buyer_phone = $invoice->buyer_phone ?? '';
        $this->buyer_address = $invoice->buyer_address ?? '';
        $this->received_date = $invoice->received_date ? $invoice->received_date->format('Y-m-d') : Carbon::now()->format('Y-m-d');
        $this->remark = $invoice->remark ?? '';
        $this->discount = $invoice->discount;
        $this->shop_id = $invoice->shop_id;
        $this->order_status = $invoice->order_status;
        $this->transition_id = $invoice->transition_id;
        $this->township_id = $invoice->township_id;


        if ($this->invoice_type === 'sell') {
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
        } elseif ($this->invoice_type === 'return') {
            $this->lost_amount = $invoice->lost_amount ?? 0.00;
            $this->originalInvoice = $invoice->originalInvoice;

            if($this->originalInvoice) {
                foreach ($this->originalInvoice->items as $originalItem) {
                    $returnedItem = $this->invoice->items->firstWhere('item_id', $originalItem->item_id);
                    $this->returnItems[] = [
                        'invoice_item_id' => $originalItem->id,
                        'item_id' => $originalItem->item_id,
                        'item_name' => $originalItem->item->name,
                        'unit_id' => $originalItem->unit_id,
                        'unit_name' => $originalItem->item->unit->name,
                        'original_quantity' => $originalItem->quantity,
                        'return_quantity' => $returnedItem ? $returnedItem->quantity : 0,
                        'price' => $originalItem->each_price,
                        'total' => ($returnedItem ? $returnedItem->quantity : 0) * $originalItem->each_price,
                    ];
                }
            }
        }

        $this->calculateTotals();
    }

    // Methods for 'sell' invoices
    public function addItem($item_id)
    {
        if ($this->invoice_type !== 'sell') return;

        $item = Item::find($item_id);
        if ($item) {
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
        if ($this->invoice_type !== 'sell') return;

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

    public function removeItem($index)
    {
        if ($this->invoice_type !== 'sell') return;

        unset($this->invoiceItems[$index]);
        $this->invoiceItems = array_values($this->invoiceItems);
        $this->calculateTotals();
    }

    public function updatedDiscount()
{
    $this->calculateTotals();
}

public function updatedLostAmount()
{
    $this->calculateTotals();
}

public function updatedDeliveryCost()
{
    $this->calculateTotals();
}

    // Methods for 'return' invoices
    public function updatedReturnItems($value, $key)
    {
        if ($this->invoice_type !== 'return') return;

        $parts = explode('.', $key);
        $index = $parts[0];

        $itemData = &$this->returnItems[$index];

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
        if ($this->invoice_type === 'sell') {
            $this->total_price = array_sum(array_column($this->invoiceItems, 'subtotal'));
            $this->net_total = $this->total_price - $this->discount + (float)$this->delivery_cost;
        } else {
            $this->total_price = array_sum(array_column($this->returnItems, 'total'));
            $this->net_total = $this->total_price - (float)$this->discount - (float)$this->lost_amount;
        }

        if ($this->net_total < 0) {
            $this->net_total = 0;
        }
    }

    public function save()
    {
        if ($this->invoice_type === 'sell') {
            $this->saveSellInvoice();
        } else {
            $this->saveReturnInvoice();
        }
    }

    private function saveSellInvoice()
    {
        $validatedData = $this->validate([
            'buyer_name' => 'required|string|max:255',
            'buyer_phone' => 'nullable|string|max:255',
            'buyer_address' => 'nullable|string|max:255',
            'received_date' => 'required|date',
            'remark' => 'nullable|string|max:255',
            'delivery_id' => 'nullable|exists:deliveries,id',
            'delivery_cost' => 'nullable|numeric|min:0',
            'shop_id' => 'required|exists:shops,id',
            'order_status' => 'required|in:pending,completed',
            'transition_id' => 'nullable|string|max:255',
            'township_id' => 'required|exists:townships,id',
            'invoiceItems' => 'required|array|min:1',
            'invoiceItems.*.quantity' => 'required|integer|min:1',
            'invoiceItems.*.each_price' => 'required|numeric|min:0',
        ]);

        // Stock validation and update logic for sell invoice
        DB::transaction(function () {

            if ($this->buyer_phone) {
        Buyer::firstOrCreate(
            ['phone' => $this->buyer_phone],
            [
                'name' => $this->buyer_name,
                'address' => $this->buyer_address,
            ]
        );
    }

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
                'shop_id' => $this->shop_id,
                'order_status' => $this->order_status,
                'transition_id' => $this->transition_id,
                'township_id' => $this->township_id,
            ]);

            $newItemIds = [];
            foreach ($this->invoiceItems as $itemData) {
                $newItemIds[] = $itemData['item_id'];
                $item = Item::find($itemData['item_id']);
                $originalItem = $originalItems->get($itemData['item_id']);
                $quantityChange = $itemData['quantity'] - ($originalItem ? $originalItem->quantity : 0);

                if ($quantityChange > 0 && $item->left_stock < $quantityChange) {
                    $this->addError('invoiceItems.'.array_search($itemData, $this->invoiceItems).'.quantity', 'Not enough stock.');
                    return;
                }

                $item->decrement('left_stock', $quantityChange);

                $this->invoice->items()->updateOrCreate(
                    ['item_id' => $itemData['item_id']],
                    ['quantity' => $itemData['quantity'], 'each_price' => $itemData['each_price'], 'unit_id' => $item->unit_id]
                );
            }

            $removedItems = $originalItems->whereNotIn('item_id', $newItemIds);
            foreach ($removedItems as $removedItem) {
                Item::find($removedItem->item_id)?->increment('left_stock', $removedItem->quantity);
                $removedItem->delete();
            }
        });

        $this->dispatch('swal:message', [
            'icon' => 'success',
            'title' => 'Sell invoice updated successfully!',
        ]);
        return redirect()->route('invoices.list');
    }

    private function saveReturnInvoice()
    {
        $this->validate([
            'discount' => 'required|numeric|min:0',
            'lost_amount' => 'required|numeric|min:0',
            'returnItems.*.return_quantity' => 'required|integer|min:0',
        ]);

        DB::transaction(function () {
            $originalReturnItems = $this->invoice->items()->get()->keyBy('item_id');

            $this->invoice->update([
                'remark' => $this->remark,
                'total_price' => $this->total_price,
                'discount' => $this->discount,
                'lost_amount' => $this->lost_amount,
                'net_total' => $this->net_total,
            ]);

            foreach ($this->returnItems as $itemData) {
                if($itemData['return_quantity'] > 0) {
                    $item = Item::find($itemData['item_id']);
                    $originalReturnItem = $originalReturnItems->get($itemData['item_id']);
                    $quantityChange = $itemData['return_quantity'] - ($originalReturnItem ? $originalReturnItem->quantity : 0);

                    $item->increment('left_stock', $quantityChange);

                    $this->invoice->items()->updateOrCreate(
                        ['item_id' => $itemData['item_id']],
                        ['quantity' => $itemData['return_quantity'], 'each_price' => $itemData['price'], 'unit_id' => $itemData['unit_id']]
                    );
                } else {
                    // If quantity is 0, remove the item from return invoice
                    $this->invoice->items()->where('item_id', $itemData['item_id'])->delete();
                }
            }
        });

        $this->dispatch('swal:message', [
            'icon' => 'success',
            'title' => 'Return invoice updated successfully!',
        ]);
        return redirect()->route('invoices.list');
    }

    public function render()
    {
        $deliveries = Delivery::all();
        $shops = Shop::all();
        $townships = Township::all();
        return view('livewire.invoice-edit', [
            'deliveries' => $deliveries,
            'shops' => $shops,
            'townships' => $townships,
        ]);
    }
}
