<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Support\InvoiceReceipt;
use App\Support\Permissions;
use Illuminate\View\View;

class InvoicePrintController extends Controller
{
    public function __invoke(Invoice $invoice): View
    {
        Permissions::authorize('invoices.list');

        return view('invoices.print', ['invoice' => $invoice, 'receipt' => InvoiceReceipt::data($invoice)]);
    }
}
