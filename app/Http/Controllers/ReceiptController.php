<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\Setting;
use App\Support\Permissions;

/**
 * Printable 80 mm receipt for a sale (opened in a hidden frame and printed).
 */
class ReceiptController extends Controller
{
    public function __invoke(Invoice $invoice)
    {
        Permissions::authorize('invoices.list');
        $invoice->load('items.item', 'paymentType', 'seller');

        return view('pos.receipt', [
            'invoice' => $invoice,
            'settings' => Setting::firstOrCreate([]),
            'autoPrint' => ! request()->boolean('view'),
        ]);
    }
}
