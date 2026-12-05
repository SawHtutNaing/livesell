<?php

namespace App\Support;

use App\Models\Tenant;
use Illuminate\Support\Facades\{DB, Schema, Storage};
use Illuminate\Support\Str;
use RuntimeException;

/** A database snapshot for one account. */
class TenantBackup
{
    public static function create(int $tenantId): string
    {
        $disk = Storage::disk('local');
        $disk->makeDirectory('data-backups');
        chmod($disk->path('data-backups'), 0700);
        $path = $disk->path('data-backups/account-'.$tenantId.'-'.now()->format('Ymd-His').'-'.Str::random(12).'.json.gz');
        $handle = gzopen($path, 'wb6');
        if ($handle === false) { throw new RuntimeException('Could not create the backup.'); }
        chmod($path, 0600);
        $write = static function (string $data) use ($handle): void {
            if (gzwrite($handle, $data) !== strlen($data)) { throw new RuntimeException('Backup write failed.'); }
        };
        try {
            DB::transaction(function () use ($tenantId, $write) {
                $tenant = Tenant::findOrFail($tenantId);
                $header = ['format' => 'eainoonar-account-backup', 'version' => 1, 'created_at' => now()->toIso8601String(),
                    'database_driver' => DB::connection()->getDriverName(), 'tenant_id' => $tenantId,
                    'migrations' => DB::table('migrations')->orderBy('id')->pluck('migration')->all()];
                $write(substr(json_encode($header, JSON_THROW_ON_ERROR), 0, -1).',"tables":{');
                $firstTable = true;
                foreach (Schema::getTableListing(schemaQualified: false) as $table) {
                    $columns = Schema::getColumnListing($table);
                    if (! in_array('tenant_id', $columns, true) && ! in_array($table, ['tenants', 'roles'], true)) { continue; }
                    $query = DB::table($table);
                    if ($table === 'tenants') {
                        $query->where('id', $tenant->id);
                    } elseif ($table === 'roles') {
                        $query->whereIn('id', DB::table('users')->where('tenant_id', $tenantId)->select('role_id'));
                    } else {
                        $query->where('tenant_id', $tenantId);
                    }
                    $write(($firstTable ? '' : ',').json_encode($table).':[');
                    $firstTable = false;
                    $firstRow = true;
                    $query->orderBy(in_array('id', $columns, true) ? 'id' : $columns[0])->chunk(250, function ($rows) use ($write, &$firstRow) {
                        foreach ($rows as $row) {
                            $write(($firstRow ? '' : ',').json_encode($row, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
                            $firstRow = false;
                        }
                    });
                    $write(']');
                }
                $write('}}');
            });
            if (! gzclose($handle)) { $handle = null; throw new RuntimeException('Backup could not be completed.'); }
            $handle = null;
            return $path;
        } catch (\Throwable $e) {
            if (is_resource($handle)) { gzclose($handle); }
            @unlink($path);
            throw $e;
        }
    }
}
