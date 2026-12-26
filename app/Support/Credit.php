<?php

namespace App\Support;

use App\Models\Buyer;
use App\Models\Invoice;
use App\Models\InvoicePayment;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Models\SupplierPayment;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Money owed to the shop (receivables, from credit sales) and by the shop (payables,
 * from credit purchases). Every payment goes through here so each invoice's and
 * purchase's paid_amount always equals the sum of its payments.
 */
class Credit
{
    // ---------------------------------------------------------------- receivables

    /**
     * A customer's sell invoices that are not fully paid, oldest first, each with `balance`.
     */
    public static function outstandingInvoices(Buyer $buyer): Collection
    {
        return Invoice::query()
            ->where('buyer_id', $buyer->id)
            ->outstanding()
            ->withBalance()
            ->orderBy('received_date')->orderBy('id')
            ->get();
    }

    /**
     * Record money a customer paid. Without an invoice, it pays off their oldest invoices first.
     *
     * @return Collection<int, InvoicePayment>
     */
    public static function receive(Buyer $buyer, float $amount, ?int $paymentTypeId, string $date, ?string $note = null, ?Invoice $invoice = null, string $errorKey = 'amount'): Collection
    {
        return DB::transaction(function () use ($buyer, $amount, $paymentTypeId, $date, $note, $invoice, $errorKey) {
            $invoices = $invoice
                ? collect([Invoice::whereKey($invoice->id)->lockForUpdate()->withBalance()->firstOrFail()])
                : static::outstandingInvoices($buyer);

            $owed = round($invoices->sum(fn ($i) => max(0, (float) $i->balance)), 2);
            $amount = round($amount, 2);

            if ($amount <= 0) {
                throw ValidationException::withMessages([$errorKey => __('Enter an amount more than 0.')]);
            }
            if ($amount > $owed + 0.001) {
                throw ValidationException::withMessages([$errorKey => __('That is more than what is owed (:amount).', ['amount' => number_format($owed)])]);
            }

            $payments = collect();
            $left = $amount;
            foreach ($invoices as $inv) {
                if ($left <= 0) {
                    break;
                }
                $pay = min($left, max(0, (float) $inv->balance));
                if ($pay <= 0) {
                    continue;
                }

                $payments->push(static::addInvoicePayment($inv, $pay, $paymentTypeId, $date, $note, $buyer->id));
                $left = round($left - $pay, 2);
            }

            return $payments;
        });
    }

    /**
     * Payment taken when the invoice is made (cash sale, or the deposit on a credit sale).
     */
    public static function addInvoicePayment(Invoice $invoice, float $amount, ?int $paymentTypeId, string $date, ?string $note = null, ?int $buyerId = null): InvoicePayment
    {
        $payment = InvoicePayment::create([
            'invoice_id' => $invoice->id,
            'buyer_id' => $buyerId ?? $invoice->buyer_id,
            'amount' => round($amount, 2),
            'payment_type_id' => $paymentTypeId,
            'paid_on' => $date,
            'note' => $note,
            'user_id' => Auth::id(),
        ]);

        Invoice::whereKey($invoice->id)->increment('paid_amount', round($amount, 2));

        return $payment;
    }

    public static function deleteInvoicePayment(InvoicePayment $payment): void
    {
        DB::transaction(function () use ($payment) {
            Invoice::whereKey($payment->invoice_id)->decrement('paid_amount', (float) $payment->amount);
            $payment->delete();
        });
    }

    // ---------------------------------------------------------------- payables

    /**
     * A supplier's purchases that are not fully paid, oldest first.
     */
    public static function unpaidPurchases(Supplier $supplier): Collection
    {
        return Purchase::query()
            ->where('supplier_id', $supplier->id)
            ->unpaid()
            ->orderBy('purchase_date')->orderBy('id')
            ->get();
    }

    /**
     * Pay a specific purchase, or settle a known supplier's oldest purchases first.
     *
     * @return Collection<int, SupplierPayment>
     */
    public static function pay(?Supplier $supplier, float $amount, ?int $paymentTypeId, string $date, ?string $note = null, ?Purchase $purchase = null, string $errorKey = 'amount'): Collection
    {
        return DB::transaction(function () use ($supplier, $amount, $paymentTypeId, $date, $note, $purchase, $errorKey) {
            // Unknown suppliers do not share an account. A payment must target one specific purchase.
            if ($purchase) {
                $target = Purchase::where('supplier_id', $supplier?->id)->whereKey($purchase->id)->lockForUpdate()->first();
                if (! $target) {
                    throw ValidationException::withMessages([$errorKey => __('Choose a valid purchase.')]);
                }
                $purchases = collect([$target]);
            } elseif ($supplier) {
                $purchases = static::unpaidPurchases($supplier);
            } else {
                throw ValidationException::withMessages([$errorKey => __('Choose a valid purchase.')]);
            }

            $owed = round($purchases->sum(fn ($p) => $p->balance()), 2);
            $amount = round($amount, 2);

            if ($amount <= 0) {
                throw ValidationException::withMessages([$errorKey => __('Enter an amount more than 0.')]);
            }
            if ($amount > $owed + 0.001) {
                throw ValidationException::withMessages([$errorKey => __('That is more than what is owed (:amount).', ['amount' => number_format($owed)])]);
            }

            $payments = collect();
            $left = $amount;
            foreach ($purchases as $p) {
                if ($left <= 0) {
                    break;
                }
                $pay = min($left, $p->balance());
                if ($pay <= 0) {
                    continue;
                }

                $payments->push(static::addSupplierPayment($p, $pay, $paymentTypeId, $date, $note));
                $left = round($left - $pay, 2);
            }

            return $payments;
        });
    }

    public static function addSupplierPayment(Purchase $purchase, float $amount, ?int $paymentTypeId, string $date, ?string $note = null): SupplierPayment
    {
        $payment = SupplierPayment::create([
            'purchase_id' => $purchase->id,
            'supplier_id' => $purchase->supplier_id,
            'amount' => round($amount, 2),
            'payment_type_id' => $paymentTypeId,
            'paid_on' => $date,
            'note' => $note,
            'user_id' => Auth::id(),
        ]);

        Purchase::whereKey($purchase->id)->increment('paid_amount', round($amount, 2));

        return $payment;
    }

    public static function deleteSupplierPayment(SupplierPayment $payment): void
    {
        DB::transaction(function () use ($payment) {
            Purchase::whereKey($payment->purchase_id)->decrement('paid_amount', (float) $payment->amount);
            $payment->delete();
        });
    }

    // ---------------------------------------------------------------- totals

    public static function totalReceivable(): float
    {
        return round((float) Invoice::query()->outstanding()->sum(DB::raw(Invoice::BALANCE_SQL)), 2);
    }

    public static function totalPayable(): float
    {
        return round((float) Purchase::query()->unpaid()->sum(DB::raw('total - paid_amount')), 2);
    }
}
