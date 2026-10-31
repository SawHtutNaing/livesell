<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Support\Tenancy;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\Storage;


class DatabaseController extends Controller
{
    /**
     * Full database dump of every shop. Only the super admin may use it (see routes).
     */
    public function download()
    {
        $fileName = 'db-backup-' . time() . '.sql';
        $directory = storage_path('app/temp');

        if (!File::isDirectory($directory)) {
            File::makeDirectory($directory, 0755, true, true);
        }

        $path = $directory . '/' . $fileName;

        $db = config('database.connections.mysql');
        $command = sprintf(
            'mysqldump --user=%s --password=%s --host=%s %s > %s',
            $db['username'],
            $db['password'],
            $db['host'],
            $db['database'],
            $path
        );

        exec($command, $output, $return_var);

        if ($return_var !== 0) {
            // Log the error or handle it in a better way
            \Log::error("Database backup failed. Output: " . implode("\n", $output));
            abort(500, 'Database backup failed. Please check the logs for more details.');
        }

        return Response::download($path)->deleteFileAfterSend(true);
    }

    /**
     * Delete the current shop's business data. Other shops, users and shop settings are kept.
     */
    public function resetData()
    {
        $tenantId = Tenancy::id();
        abort_if($tenantId === null, 403);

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
            'items',
            'expense_details',
            'expense_groups',
            'buyers',
            'deliveries',
            'townships',
            'shops',
            'owners',
            'categories',
            'units',
        ];

        DB::transaction(function () use ($tables, $tenantId) {
            foreach ($tables as $table) {
                DB::table($table)->where('tenant_id', $tenantId)->delete();
            }
        });

        return redirect()->route('dashboard')->with('status', 'Shop data has been reset.');
    }
}
