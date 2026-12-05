<?php

namespace App\Support;

use App\Models\Buyer;
use App\Models\Invoice;
use App\Models\InvoicePayment;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Customer receivables from credit sales. Each invoice's paid amount equals
 * the sum of its customer payments.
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

    // ---------------------------------------------------------------- totals

    public static function totalReceivable(): float
    {
        return round((float) Invoice::query()->outstanding()->sum(DB::raw(Invoice::BALANCE_SQL)), 2);
    }

}
