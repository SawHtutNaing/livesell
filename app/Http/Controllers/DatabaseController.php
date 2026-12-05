<?php
namespace App\Http\Controllers;

use App\Support\{Tenancy, TenantBackup};
use Illuminate\Support\Facades\Gate;

class DatabaseController extends Controller
{
    public function backup()
    {
        Gate::authorize('backup-data');
        $tenantId = Tenancy::id();
        abort_if($tenantId === null, 403);
        $path = TenantBackup::create($tenantId);
        return response()->download($path, 'eainoonar-backup-'.now()->format('Y-m-d-His').'.json.gz', [
            'Content-Type' => 'application/gzip', 'Cache-Control' => 'private, no-store',
        ])->deleteFileAfterSend(true);
    }
}
