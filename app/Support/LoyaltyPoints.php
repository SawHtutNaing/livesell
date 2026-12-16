<?php

namespace App\Support;

use App\Models\Buyer;
use App\Models\BuyerPointLog;
use App\Models\Invoice;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Customer loyalty points. Every change goes through here, so the balance on the
 * customer always matches the sum of their point log.
 */
class LoyaltyPoints
{
    public static function enabled(): bool
    {
        return (bool) (\App\Models\Setting::query()->value('loyalty_points_enabled') ?? false);
    }

    /**
     * Add (positive) or take off (negative) points and log it.
     *
     * @throws ValidationException when the balance would go below zero
     */
    public static function change(Buyer $buyer, int $change, string $type, ?string $note = null, ?Invoice $invoice = null, string $errorKey = 'points'): ?BuyerPointLog
    {
        if ($change === 0) {
            return null;
        }

        return DB::transaction(function () use ($buyer, $change, $type, $note, $invoice, $errorKey) {
            $fresh = Buyer::whereKey($buyer->id)->lockForUpdate()->firstOrFail();
            $balance = (int) $fresh->points + $change;

            if ($balance < 0) {
                throw ValidationException::withMessages([
                    $errorKey => __(':name only has :n points.', ['name' => $fresh->name, 'n' => $fresh->points]),
                ]);
            }

            $fresh->update(['points' => $balance]);
            $buyer->points = $balance;

            return BuyerPointLog::create([
                'buyer_id' => $fresh->id,
                'invoice_id' => $invoice?->id,
                'invoice_number' => $invoice?->invoice_number,
                'user_id' => Auth::id(),
                'type' => $type,
                'change' => $change,
                'balance_after' => $balance,
                'note' => $note,
            ]);
        });
    }

    /**
     * Points for a new invoice: first the points used, then the points earned.
     */
    public static function applyToInvoice(Invoice $invoice, Buyer $buyer, int $earned, int $used): void
    {
        if (! self::enabled()) {
            return;
        }

        self::change($buyer, -$used, 'redeem', null, $invoice, 'points_used');
        self::change($buyer, $earned, 'earn', null, $invoice, 'points_earned');
    }

    /**
     * Undo an invoice's points when it is deleted: take back what it earned and return
     * what it used. If the customer already spent the earned points, take back what is left.
     */
    public static function reverseInvoice(Invoice $invoice): void
    {
        $buyer = $invoice->buyer_id ? Buyer::find($invoice->buyer_id) : null;
        if (! $buyer || ($invoice->points_earned == 0 && $invoice->points_used == 0)) {
            return;
        }

        $net = (int) $invoice->points_used - (int) $invoice->points_earned;
        $net = max($net, -(int) $buyer->points);

        self::change($buyer, $net, 'reverse', 'Invoice ' . $invoice->invoice_number . ' deleted', $invoice);
    }

    /**
     * Suggested points for an invoice total, from Settings (1 point per X Ks).
     */
    public static function suggest(float $total, ?int $perAmount): int
    {
        return $perAmount ? (int) floor(max(0, $total) / $perAmount) : 0;
    }
}
