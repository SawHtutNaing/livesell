<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Support\Tenancy;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;


class DatabaseController extends Controller
{
    /**
     * Full database dump of every shop. Only the super admin may use it (see routes).
     */
    /**
     * Delete the current shop's business data. Other shops, users and shop settings are kept.
     */
    public function resetData()
    {
        $tenantId = Tenancy::id();
        abort_if($tenantId === null, 403);

        $visionImages = \App\Models\ItemPhoto::query()->pluck('path')->all();

        // Children before parents, so foreign keys never block a delete.
        $tables = [
            'logs',
            'buyer_point_logs',
            'invoice_payments',
            'invoice_items',
            'invoices',
            'supplier_payments',
            'purchase_items',
            'purchases',
            'suppliers',
            'item_logs',
            'item_unit',
            'item_aliases',
            'item_photos',
            'items',
            'expense_details',
            'expense_groups',
            'buyers',
            'deliveries',
            'townships',
            'shops',
            'categories',
            'units',
        ];

        DB::transaction(function () use ($tables, $tenantId) {
            foreach ($tables as $table) {
                DB::table($table)->where('tenant_id', $tenantId)->delete();
            }
        });

        Storage::disk('local')->delete($visionImages);

        return redirect()->route('dashboard')->with('status', 'Shop data has been reset.');
    }
}
