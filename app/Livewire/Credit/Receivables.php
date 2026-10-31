<?php

namespace App\Livewire\Credit;

use App\Models\Buyer;
use App\Models\Invoice;
use App\Models\InvoicePayment;
use App\Models\PaymentType;
use App\Support\Credit;
use App\Support\Permissions;
use App\Support\TenantRule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Receivables: customers who bought on credit, what each still owes, and taking their payments.
 */
#[Layout('layouts.app')]
class Receivables extends Component
{
    public string $search = '';

    #[Url(as: 'buyer')]
    public ?int $buyerId = null;

    // Receive-payment form
    public $amount = null;
    public ?int $invoice_id = null; // null = oldest invoices first
    public ?int $payment_type_id = null;
    public string $paid_on = '';
    public string $note = '';

    public ?int $paymentIdToDelete = null;

    public function mount(): void
    {
        Permissions::authorize('receivables.list');
        $this->paid_on = now()->toDateString();
        $this->payment_type_id = PaymentType::orderBy('id')->value('id');
        if ($this->buyerId) {
            $this->open($this->buyerId);
        }
    }

    public function open(int $buyerId): void
    {
        $buyer = Buyer::findOrFail($buyerId);
        $this->buyerId = $buyer->id;
        $this->invoice_id = null;
        $this->note = '';
        $this->amount = round(Credit::outstandingInvoices($buyer)->sum('balance'), 2);
        $this->resetErrorBag();
    }

    public function close(): void
    {
        $this->reset(['buyerId', 'amount', 'invoice_id', 'note']);
    }

    public function updatedInvoiceId(): void
    {
        $buyer = Buyer::find($this->buyerId);
        if (! $buyer) {
            return;
        }
        $invoices = Credit::outstandingInvoices($buyer);
        $this->amount = round($this->invoice_id
            ? (float) optional($invoices->firstWhere('id', $this->invoice_id))->balance
            : $invoices->sum('balance'), 2);
    }

    public function receive(): void
    {
        Permissions::authorize('receivables.create');
        $this->validate([
            'amount' => 'required|numeric|min:0.01',
            'payment_type_id' => ['nullable', TenantRule::exists('payment_types')],
            'paid_on' => 'required|date',
            'note' => 'nullable|string|max:255',
            'invoice_id' => ['nullable', TenantRule::exists('invoices')],
        ]);

        $buyer = Buyer::findOrFail($this->buyerId);
        $invoice = $this->invoice_id ? Invoice::where('buyer_id', $buyer->id)->findOrFail($this->invoice_id) : null;

        $payments = Credit::receive($buyer, (float) $this->amount, $this->payment_type_id, $this->paid_on, $this->note ?: null, $invoice);

        $this->dispatch('swal:message', [
            'icon' => 'success',
            'title' => 'Received ' . number_format($payments->sum('amount')) . ' from ' . $buyer->name,
        ]);
        $this->open($buyer->id);
    }

    public function deletePayment(int $paymentId): void
    {
        Permissions::authorize('receivables.delete');
        $this->paymentIdToDelete = $paymentId;
        $this->dispatch('swal:confirm', [
            'title' => 'Delete this payment?',
            'text' => 'The amount will be owed again.',
            'icon' => 'warning',
            'confirmButtonText' => 'Yes, delete it',
            'onConfirm' => 'receivablePaymentDeleteConfirmed',
        ]);
    }

    #[On('receivablePaymentDeleteConfirmed')]
    public function deletePaymentConfirmed(): void
    {
        Permissions::authorize('receivables.delete');
        $payment = InvoicePayment::findOrFail($this->paymentIdToDelete);
        Credit::deleteInvoicePayment($payment);
        $this->paymentIdToDelete = null;
        $this->dispatch('swal:message', ['icon' => 'success', 'title' => 'Payment deleted.']);
        if ($this->buyerId) {
            $this->open($this->buyerId);
        }
    }

    public function render()
    {
        // Customers who owe, with their total, oldest invoice and overdue amount
        $rows = Invoice::query()
            ->outstanding()
            ->whereNotNull('buyer_id')
            ->withBalance()
            ->with('buyer')
            ->get()
            ->groupBy('buyer_id')
            ->map(function ($invoices) {
                $today = now()->startOfDay();

                return (object) [
                    'buyer' => $invoices->first()->buyer,
                    'count' => $invoices->count(),
                    'balance' => round($invoices->sum('balance'), 2),
                    'oldest' => $invoices->min('received_date'),
                    'overdue' => round($invoices->filter(fn ($i) => $i->due_date && $i->due_date->lt($today))->sum('balance'), 2),
                ];
            })
            ->filter(fn ($r) => $r->buyer && ($this->search === ''
                || str_contains(mb_strtolower($r->buyer->name), mb_strtolower($this->search))
                || str_contains((string) $r->buyer->phone, $this->search)))
            ->sortByDesc('balance')
            ->values();

        $buyer = $this->buyerId ? Buyer::find($this->buyerId) : null;

        return view('livewire.credit.receivables', [
            'rows' => $rows,
            'total' => round($rows->sum('balance'), 2),
            'overdue' => round($rows->sum('overdue'), 2),
            'buyer' => $buyer,
            'openInvoices' => $buyer ? Credit::outstandingInvoices($buyer) : collect(),
            'payments' => $buyer
                ? InvoicePayment::where('buyer_id', $buyer->id)->with('invoice', 'paymentType', 'user')->latest('paid_on')->latest('id')->limit(30)->get()
                : collect(),
            'paymentTypes' => PaymentType::orderBy('id')->get(),
        ]);
    }
}
