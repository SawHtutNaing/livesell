<?php

use App\Support\EainoonarStock;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Only accounts that applied the user's original PDF import are authorized for this reset.
        $tenantIds = DB::table('inventory_imports')->where('source_key', 'eainoonar-stock-2026-11-21')
            ->distinct()->pluck('tenant_id');
        foreach ($tenantIds as $tenantId) {
            $result = EainoonarStock::resetAndImport((int) $tenantId);
            if (! $result['already_imported'] && ! app()->environment('testing')) {
                echo "\nEain Noonar category reset: account {$tenantId}; {$result['items']} items, {$result['categories']} categories, 2954 Dz, 3755 Pcs.\n";
                echo "Private backup: {$result['backup_path']}\n";
            }
        }
    }

    public function down(): void
    {
        throw new RuntimeException('Restore the private pre-import backup to undo this authorized data reset.');
    }
};
