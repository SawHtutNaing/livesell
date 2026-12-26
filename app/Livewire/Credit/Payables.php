<?php

namespace App\Livewire\Credit;

use App\Models\PaymentType;
use App\Models\Purchase;
use App\Models\Supplier;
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
    public string $supplierFilter = '';

    #[Url(as: 'purchase')]
    public ?int $unknownPurchaseId = null;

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
        if ($this->unknownPurchaseId) {
            $this->openPurchase($this->unknownPurchaseId);
        } elseif ($this->supplierId) {
            $this->open($this->supplierId);
        }
    }

    public function open(int $supplierId): void
    {
        $supplier = Supplier::findOrFail($supplierId);
        $this->unknownPurchaseId = null;
        $this->paymentIdToDelete = null;
        $this->supplierId = $supplier->id;
        $this->purchase_id = null;
        $this->note = '';
        $this->amount = round(Credit::unpaidPurchases($supplier)->sum(fn ($p) => $p->balance()), 2);
        $this->resetErrorBag();
    }

    public function openPurchase(int $id): void
    {
        $purchase = Purchase::whereNull('supplier_id')->findOrFail($id);
        $this->supplierId = null;
        $this->paymentIdToDelete = null;
        $this->unknownPurchaseId = $purchase->id;
        $this->purchase_id = null;
        $this->note = '';
        $this->amount = $purchase->balance();
        $this->resetErrorBag();
    }

    public function close(): void
    {
        $this->reset(['supplierId', 'unknownPurchaseId', 'amount', 'purchase_id', 'paymentIdToDelete', 'note']);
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

        if ((! $this->unknownPurchaseId && ! $this->supplierId)
            || ($this->unknownPurchaseId && ($this->supplierId || $this->purchase_id))) {
            $this->addError('amount', __('Choose a valid purchase.'));
            return;
        }
        $supplier = $this->unknownPurchaseId ? null : Supplier::findOrFail($this->supplierId);
        $targetId = $this->unknownPurchaseId ?? $this->purchase_id;
        $purchase = $targetId ? Purchase::where('supplier_id', $supplier?->id)->find($targetId) : null;
        if ($targetId && ! $purchase) {
            $this->addError('amount', __('Choose a valid purchase.'));
            return;
        }

        $payments = Credit::pay($supplier, (float) $this->amount, $this->payment_type_id, $this->paid_on, $this->note ?: null, $purchase);

        $this->dispatch('swal:message', [
            'icon' => 'success',
            'title' => __('Paid :amount to :name', ['amount' => number_format($payments->sum('amount')), 'name' => $supplier?->name ?? $purchase->purchase_number]),
        ]);
        if ($supplier) {
            $this->open($supplier->id);
        } else {
            $this->openPurchase($purchase->id);
        }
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
        $account = $this->unknownPurchaseId
            ? Purchase::whereNull('supplier_id')->findOrFail($this->unknownPurchaseId)
            : Supplier::findOrFail($this->supplierId);
        $payment = $account->payments()->find($this->paymentIdToDelete);
        if (! $payment) {
            $this->paymentIdToDelete = null;
            return;
        }
        Credit::deleteSupplierPayment($payment);
        $this->paymentIdToDelete = null;
        $this->dispatch('swal:message', ['icon' => 'success', 'title' => __('Payment deleted.')]);
        if ($this->unknownPurchaseId) {
            $this->openPurchase($this->unknownPurchaseId);
        } elseif ($this->supplierId) {
            $this->open($this->supplierId);
        }
    }

    public function render()
    {
        $today = now()->startOfDay();
        $rows = Purchase::query()->unpaid()->filterSupplier($this->supplierFilter)->with('supplier')->get()
            ->groupBy(fn ($p) => $p->supplier_id === null ? 'po-'.$p->id : 'supplier-'.$p->supplier_id)
            ->map(fn ($purchases, $key) => (object) [
                'key' => $key,
                'supplier' => $purchases->first()->supplier,
                'unknownPurchase' => $purchases->first()->supplier_id === null ? $purchases->first() : null,
                'count' => $purchases->count(),
                'balance' => round($purchases->sum(fn ($p) => $p->balance()), 2),
                'oldest' => $purchases->min('purchase_date'),
                'overdue' => round($purchases->filter(fn ($p) => $p->due_date && $p->due_date->lt($today))->sum(fn ($p) => $p->balance()), 2),
            ])
            ->filter(fn ($r) => ($r->supplier || $r->unknownPurchase) && ($this->search === ''
                || str_contains(mb_strtolower($r->supplier?->name ?? __('Unknown supplier')), mb_strtolower($this->search))
                || str_contains((string) $r->supplier?->phone, $this->search)
                || str_contains(mb_strtolower((string) $r->unknownPurchase?->purchase_number), mb_strtolower($this->search))))
            ->sortByDesc('balance')
            ->values();

        $supplier = $this->supplierId ? Supplier::find($this->supplierId) : null;

        $unknownPurchase = ! $supplier && $this->unknownPurchaseId
            ? Purchase::whereNull('supplier_id')->find($this->unknownPurchaseId) : null;
        $payments = $supplier?->payments() ?? $unknownPurchase?->payments();

        return view('livewire.credit.payables', [
            'rows' => $rows,
            'total' => round($rows->sum('balance'), 2),
            'overdue' => round($rows->sum('overdue'), 2),
            'supplier' => $supplier,
            'unknownPurchase' => $unknownPurchase,
            'openPurchases' => $supplier ? Credit::unpaidPurchases($supplier)
                : collect($unknownPurchase?->balance() > 0 ? [$unknownPurchase] : []),
            'payments' => $payments?->with('purchase', 'paymentType', 'user')->latest('paid_on')->latest('id')->limit(30)->get() ?? collect(),
            'paymentTypes' => PaymentType::orderBy('id')->get(),
        ]);
    }
}
