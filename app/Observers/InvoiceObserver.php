<?php

namespace App\Observers;

use App\Models\Invoice;
use App\Models\Log;
use Illuminate\Support\Facades\Auth;

class InvoiceObserver
{
    /**
     * Handle the Invoice "created" event.
     */
    public function created(Invoice $invoice): void
    {
        // Log creation
        Log::create([
            'user_id' => Auth::id(),
            'action' => 'invoice_created',
            'loggable_type' => Invoice::class,
            'loggable_id' => $invoice->id,
            'new_data' => $invoice->toArray(),
        ]);
    }

    /**
     * Handle the Invoice "updated" event.
     */
    public function updated(Invoice $invoice): void
    {
        // Log changes
        if ($invoice->isDirty()) {
            Log::create([
                'user_id' => Auth::id(),
                'action' => 'invoice_updated',
                'loggable_type' => Invoice::class,
                'loggable_id' => $invoice->id,
                'old_data' => $invoice->getOriginal(),
                'new_data' => $invoice->getChanges(),
            ]);
        }
    }

    /**
     * Handle the Invoice "deleted" event.
     */
    public function deleted(Invoice $invoice): void
    {
        // Log deletion
        Log::create([
            'user_id' => Auth::id(),
            'action' => 'invoice_deleted',
            'loggable_type' => Invoice::class,
            'loggable_id' => $invoice->id,
            'old_data' => $invoice->toArray(),
        ]);
    }

    /**
     * Handle the Invoice "restored" event.
     */
    public function restored(Invoice $invoice): void
    {
        //
    }

    /**
     * Handle the Invoice "force deleted" event.
     */
    public function forceDeleted(Invoice $invoice): void
    {
        //
    }
}
