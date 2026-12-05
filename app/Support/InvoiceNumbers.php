<?php

namespace App\Support;

use App\Models\Invoice;
use Carbon\CarbonImmutable;
use DateTimeInterface;
use InvalidArgumentException;

class InvoiceNumbers
{
    /** Assign once, using the issue day rather than the editable sale/refund date. */
    public static function assign(Invoice $invoice, ?DateTimeInterface $issuedAt = null): string
    {
        if (! $invoice->exists || ! $invoice->tenant_id) {
            throw new InvalidArgumentException('Invoice numbering requires a saved invoice with a shop account.');
        }
        if (filled($invoice->invoice_number)) {
            return $invoice->invoice_number;
        }

        $prefix = match ($invoice->invoice_type) {
            'sell' => 'EON',
            'return' => 'RF',
            default => throw new InvalidArgumentException('Unsupported invoice type.'),
        };
        $issuedAt = ($issuedAt ? CarbonImmutable::instance($issuedAt) : CarbonImmutable::now())
            ->setTimezone(config('app.timezone'));
        $connection = $invoice->getConnection();

        $number = $connection->transaction(function () use ($invoice, $prefix, $issuedAt, $connection) {
            $key = ['tenant_id' => $invoice->tenant_id, 'number_date' => $issuedAt->toDateString(), 'prefix' => $prefix];
            // Upsert obtains a write lock even when the row already exists, avoiding
            // shared-to-exclusive lock upgrades between concurrent MySQL requests.
            $connection->table('invoice_number_sequences')->upsert([$key + [
                'last_number' => 0, 'created_at' => $issuedAt, 'updated_at' => $issuedAt,
            ]], array_keys($key), ['updated_at']);
            $sequence = $connection->table('invoice_number_sequences')->where($key)->lockForUpdate()->first();
            // Another request may already have numbered this invoice while we waited.
            $saved = $invoice->newQueryWithoutScopes()->whereKey($invoice->id)->lockForUpdate()->firstOrFail();
            if (filled($saved->invoice_number)) {
                return $saved->invoice_number;
            }

            $next = (int) $sequence->last_number + 1;
            $connection->table('invoice_number_sequences')->where('id', $sequence->id)->update([
                'last_number' => $next, 'updated_at' => $issuedAt,
            ]);

            $number = $prefix.'-'.$issuedAt->format('Ymd').'-'.str_pad((string) $next, 4, '0', STR_PAD_LEFT);
            $saved->update(['invoice_number' => $number]);

            return $number;
        }, 5);

        $invoice->setAttribute('invoice_number', $number)->syncOriginalAttribute('invoice_number');

        return $number;
    }
}
