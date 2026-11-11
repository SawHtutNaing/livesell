<?php

namespace App\Livewire;

use App\Models\Item;
use App\Models\ItemUnit;
use App\Models\PaymentType;
use App\Models\Setting;
use App\Support\Bookshop;
use App\Support\Permissions;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Counter sale: scan an ISBN / barcode or search a title, the cart fills,
 * take the money and print the receipt.
 */
#[Layout('layouts.app')]
class BookPos extends Component
{
    public string $search = '';
    public array $results = [];

    /** @var array<int, array{item_id:int, title:string, author:?string, price:float, quantity:int, stock:int}> */
    public array $cart = [];

    public string $customer_name = '';
    public string $customer_phone = '';
    public $discount = 0;
    public $received = null;      // money handed over (cash), to show the change
    public $paid = null;          // what is paid now; empty = all of it
    public ?int $payment_type_id = null;

    public ?int $lastInvoiceId = null;
    public ?string $lastInvoiceNumber = null;

    public function mount(): void
    {
        Permissions::authorize('invoices.create');
        $this->payment_type_id = PaymentType::orderBy('id')->value('id');
    }

    /** Enter in the search box: a scanned barcode adds the book at once; text searches. */
    public function scanOrSearch(): void
    {
        $term = trim($this->search);
        if ($term === '') {
            return;
        }

        $exact = Item::query()->where(fn ($q) => $q->where('barcode', $term)->orWhere('code', $term))->first();
        if ($exact) {
            $this->add($exact->id);
            $this->search = '';
            $this->results = [];
            $this->dispatch('scanned');
            return;
        }

        $this->updatedSearch();
        if (count($this->results) === 1) {
            $this->add($this->results[0]['id']);
            $this->search = '';
            $this->results = [];
        }
    }

    public function updatedSearch(): void
    {
        $term = trim($this->search);
        if (mb_strlen($term) < 2) {
            $this->results = [];
            return;
        }

        $unitId = Bookshop::copyUnit()->id;
        $books = Item::query()
            ->where(fn ($q) => $q->where('name', 'like', "%{$term}%")
                ->orWhere('author', 'like', "%{$term}%")
                ->orWhere('barcode', $term)
                ->orWhere('code', $term))
            ->orderByRaw('CASE WHEN left_stock > 0 THEN 0 ELSE 1 END')
            ->orderBy('name')
            ->limit(10)
            ->get(['id', 'name', 'author', 'level', 'left_stock', 'shelf']);
        $prices = ItemUnit::whereIn('item_id', $books->pluck('id'))->where('unit_id', $unitId)->pluck('price', 'item_id');

        $this->results = $books->map(fn ($b) => [
            'id' => $b->id,
            'title' => $b->name,
            'author' => $b->author,
            'level' => $b->level,
            'stock' => (int) $b->left_stock,
            'shelf' => $b->shelf,
            'price' => (float) ($prices[$b->id] ?? 0),
        ])->all();
    }

    public function add(int $itemId): void
    {
        $this->resetErrorBag();
        $book = Item::find($itemId);
        if (! $book) {
            return;
        }

        foreach ($this->cart as $i => $line) {
            if ($line['item_id'] === $book->id) {
                if ($line['quantity'] + 1 > $book->left_stock) {
                    $this->addError('search', __('Only :n pcs of :item in stock.', ['n' => $book->left_stock, 'item' => $book->name]));
                    return;
                }
                $this->cart[$i]['quantity']++;
                return;
            }
        }

        if ($book->left_stock < 1) {
            $this->addError('search', __(':item is out of stock.', ['item' => $book->name]));
            return;
        }

        $this->cart[] = [
            'item_id' => $book->id,
            'title' => $book->name,
            'author' => $book->author,
            'price' => Bookshop::price($book),
            'quantity' => 1,
            'stock' => (int) $book->left_stock,
        ];
        $this->lastInvoiceId = null;
    }

    public function increase(int $index): void
    {
        if (isset($this->cart[$index]) && $this->cart[$index]['quantity'] < $this->cart[$index]['stock']) {
            $this->cart[$index]['quantity']++;
        }
    }

    public function decrease(int $index): void
    {
        if (! isset($this->cart[$index])) {
            return;
        }
        $this->cart[$index]['quantity']--;
        if ($this->cart[$index]['quantity'] < 1) {
            $this->remove($index);
        }
    }

    public function remove(int $index): void
    {
        unset($this->cart[$index]);
        $this->cart = array_values($this->cart);
    }

    public function updatedCart($value, $key): void
    {
        [$i, $field] = array_pad(explode('.', $key), 2, null);
        if (! isset($this->cart[$i])) {
            return;
        }
        if ($field === 'quantity') {
            $this->cart[$i]['quantity'] = max(1, min((int) $value, $this->cart[$i]['stock']));
        }
        if ($field === 'price') {
            $this->cart[$i]['price'] = max(0, round((float) $value, 2));
        }
    }

    public function subtotal(): float
    {
        return round(collect($this->cart)->sum(fn ($l) => $l['quantity'] * $l['price']), 2);
    }

    public function total(): float
    {
        return max(0, round($this->subtotal() - (float) $this->discount, 2));
    }

    public function clearCart(): void
    {
        $this->reset(['cart', 'customer_name', 'customer_phone', 'discount', 'received', 'paid', 'search', 'results']);
        $this->resetErrorBag();
    }

    public function checkout(): void
    {
        Permissions::authorize('invoices.create');
        $this->validate([
            'cart' => 'required|array|min:1',
            'customer_name' => 'nullable|string|max:255',
            'customer_phone' => 'nullable|string|max:20',
            'discount' => 'nullable|numeric|min:0|max:' . $this->subtotal(),
            'paid' => 'nullable|numeric|min:0|max:' . $this->total(),
            'received' => 'nullable|numeric|min:0',
            'payment_type_id' => ['nullable', \App\Support\TenantRule::exists('payment_types')],
        ], [
            'cart.required' => __('Add at least one book.'),
            'paid.max' => __('Paid now cannot be more than the net total.'),
        ]);

        if (($this->paid !== null && $this->paid !== '' && (float) $this->paid < $this->total()) && trim($this->customer_phone) === '') {
            $this->addError('customer_phone', __('A customer phone is needed when part of the money is owed.'));
            return;
        }

        try {
            $invoice = Bookshop::sell($this->cart, [
                'name' => $this->customer_name,
                'phone' => $this->customer_phone,
                'discount' => (float) $this->discount,
                'paid' => $this->paid === null || $this->paid === '' ? $this->total() : (float) $this->paid,
                'payment_type_id' => $this->payment_type_id,
            ]);
        } catch (ValidationException $e) {
            $this->setErrorBag($e->validator->errors());
            return;
        }

        $this->clearCart();
        $this->lastInvoiceId = $invoice->id;
        $this->lastInvoiceNumber = $invoice->invoice_number;

        $this->dispatch('swal:message', ['icon' => 'success', 'title' => __('Sale :number saved.', ['number' => $invoice->invoice_number])]);
        $this->dispatch('sale-done', id: $invoice->id, url: route('pos.receipt', $invoice));
    }

    public function render()
    {
        return view('livewire.book-pos', [
            'paymentTypes' => PaymentType::orderBy('id')->get(),
            'subtotal' => $this->subtotal(),
            'total' => $this->total(),
            'currency' => Setting::query()->value('currency') ?: 'Ks',
        ]);
    }
}
