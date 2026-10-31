<?php

namespace App\Livewire\Credit;

use App\Models\PaymentType;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Models\SupplierPayment;
use App\Support\Credit;
use App\Support\Permissions;
use App\Support\TenantRule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Payables: what the shop still owes each supplier, and paying them.
 */
#[Layout('layouts.app')]
class Payables extends Component
{
    public string $search = '';

    #[Url(as: 'supplier')]
    public ?int $supplierId = null;

    public $amount = null;
    public ?int $purchase_id = null; // null = oldest purchases first
    public ?int $payment_type_id = null;
    public string $paid_on = '';
    public string $note = '';

    public ?int $paymentIdToDelete = null;

    public function mount(): void
    {
        Permissions::authorize('payables.list');
        $this->paid_on = now()->toDateString();
        $this->payment_type_id = PaymentType::orderBy('id')->value('id');
        if ($this->supplierId) {
            $this->open($this->supplierId);
        }
    }

    public function open(int $supplierId): void
    {
        $supplier = Supplier::findOrFail($supplierId);
        $this->supplierId = $supplier->id;
        $this->purchase_id = null;
        $this->note = '';
        $this->amount = round(Credit::unpaidPurchases($supplier)->sum(fn ($p) => $p->balance()), 2);
        $this->resetErrorBag();
    }

    public function close(): void
    {
        $this->reset(['supplierId', 'amount', 'purchase_id', 'note']);
    }

    public function updatedPurchaseId(): void
    {
        $supplier = Supplier::find($this->supplierId);
        if (! $supplier) {
            return;
        }
        $purchases = Credit::unpaidPurchases($supplier);
        $this->amount = round($this->purchase_id
            ? (float) optional($purchases->firstWhere('id', $this->purchase_id))->balance()
            : $purchases->sum(fn ($p) => $p->balance()), 2);
    }

    public function pay(): void
    {
        Permissions::authorize('payables.create');
        $this->validate([
            'amount' => 'required|numeric|min:0.01',
            'payment_type_id' => ['nullable', TenantRule::exists('payment_types')],
            'paid_on' => 'required|date',
            'note' => 'nullable|string|max:255',
            'purchase_id' => ['nullable', TenantRule::exists('purchases')],
        ]);

        $supplier = Supplier::findOrFail($this->supplierId);
        $purchase = $this->purchase_id ? Purchase::where('supplier_id', $supplier->id)->findOrFail($this->purchase_id) : null;

        $payments = Credit::pay($supplier, (float) $this->amount, $this->payment_type_id, $this->paid_on, $this->note ?: null, $purchase);

        $this->dispatch('swal:message', [
            'icon' => 'success',
            'title' => __('Paid :amount to :name', ['amount' => number_format($payments->sum('amount')), 'name' => $supplier->name]),
        ]);
        $this->open($supplier->id);
    }

    public function deletePayment(int $paymentId): void
    {
        Permissions::authorize('payables.delete');
        $this->paymentIdToDelete = $paymentId;
        $this->dispatch('swal:confirm', [
            'title' => __('Delete this payment?'),
            'text' => __('The amount will be owed again.'),
            'icon' => 'warning',
            'confirmButtonText' => __('Yes, delete it'),
            'onConfirm' => 'payablePaymentDeleteConfirmed',
        ]);
    }

    #[On('payablePaymentDeleteConfirmed')]
    public function deletePaymentConfirmed(): void
    {
        Permissions::authorize('payables.delete');
        Credit::deleteSupplierPayment(SupplierPayment::findOrFail($this->paymentIdToDelete));
        $this->paymentIdToDelete = null;
        $this->dispatch('swal:message', ['icon' => 'success', 'title' => __('Payment deleted.')]);
        if ($this->supplierId) {
            $this->open($this->supplierId);
        }
    }

    public function render()
    {
        $today = now()->startOfDay();
        $rows = Purchase::query()->unpaid()->with('supplier')->get()
            ->groupBy('supplier_id')
            ->map(fn ($purchases) => (object) [
                'supplier' => $purchases->first()->supplier,
                'count' => $purchases->count(),
                'balance' => round($purchases->sum(fn ($p) => $p->balance()), 2),
                'oldest' => $purchases->min('purchase_date'),
                'overdue' => round($purchases->filter(fn ($p) => $p->due_date && $p->due_date->lt($today))->sum(fn ($p) => $p->balance()), 2),
            ])
            ->filter(fn ($r) => $r->supplier && ($this->search === ''
                || str_contains(mb_strtolower($r->supplier->name), mb_strtolower($this->search))
                || str_contains((string) $r->supplier->phone, $this->search)))
            ->sortByDesc('balance')
            ->values();

        $supplier = $this->supplierId ? Supplier::find($this->supplierId) : null;

        return view('livewire.credit.payables', [
            'rows' => $rows,
            'total' => round($rows->sum('balance'), 2),
            'overdue' => round($rows->sum('overdue'), 2),
            'supplier' => $supplier,
            'openPurchases' => $supplier ? Credit::unpaidPurchases($supplier) : collect(),
            'payments' => $supplier
                ? SupplierPayment::where('supplier_id', $supplier->id)->with('purchase', 'paymentType', 'user')->latest('paid_on')->latest('id')->limit(30)->get()
                : collect(),
            'paymentTypes' => PaymentType::orderBy('id')->get(),
        ]);
    }
}
