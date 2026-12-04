<?php

namespace App\Support;

use App\Models\{Category, Item, Owner, PaymentType, Shop, Supplier, Tenant, Township, Unit};
use Illuminate\Support\Facades\{DB, Storage};
use Illuminate\Support\Str;
use RuntimeException;

/** The reviewed opening inventory supplied in EON 21 Store Taking.pdf. */
class EainoonarStock
{
    public const SOURCE_KEY = 'eainoonar-stock-2026-11-21';

    // Children before parents. Login accounts, tenant accounts and settings are retained.
    public const TABLES = [
        'logs', 'buyer_point_logs', 'invoice_payments', 'invoice_items', 'invoices',
        'supplier_payments', 'purchase_items', 'purchases', 'item_logs',
        'item_variant_prices', 'item_variants', 'item_unit', 'items', 'suppliers',
        'expense_details', 'expense_groups', 'buyers', 'deliveries', 'townships',
        'shops', 'owners', 'categories', 'units', 'payment_types',
    ];

    public static function catalog(): array
    {
        $catalog = json_decode(file_get_contents(database_path('data/'.self::SOURCE_KEY.'.json')), true, 512, JSON_THROW_ON_ERROR);
        $codes = [];
        foreach ($catalog['items'] as $row) {
            $code = mb_strtolower($row['code']);
            if (isset($codes[$code]) || trim($row['name']) === '' || mb_strlen($row['name']) > 255
                || trim($row['supplier']) === '' || ! in_array($row['unit'], ['Dz', 'Pcs'], true)
                || ! is_int($row['stock']) || $row['stock'] < 0) {
                throw new RuntimeException('Invalid opening-stock catalog. Nothing has been deleted.');
            }
            $codes[$code] = true;
        }
        $totals = self::totals($catalog['items']);
        if (count($codes) !== 242 || $totals !== ['Dz' => 2954, 'Pcs' => 3755]) {
            throw new RuntimeException('The opening-stock catalog does not match the reviewed PDF.');
        }
        return $catalog;
    }

    public static function totals(array $rows): array
    {
        $totals = ['Dz' => 0, 'Pcs' => 0];
        foreach ($rows as $row) { $totals[$row['unit']] += $row['stock']; }
        return $totals;
    }

    public static function imported(int $tenantId): bool
    {
        return DB::table('inventory_imports')->where('tenant_id', $tenantId)->where('source_key', self::SOURCE_KEY)->exists();
    }

    public static function resetAndImport(int $tenantId): array
    {
        $catalog = self::catalog(); // Validate the entire source before any write.
        return Tenancy::runAs($tenantId, fn () => DB::transaction(function () use ($tenantId, $catalog) {
            $tenant = Tenant::lockForUpdate()->findOrFail($tenantId);
            if (self::imported($tenantId)) {
                return ['already_imported' => true];
            }
            $backup = self::backup($tenantId);
            foreach (self::TABLES as $table) {
                DB::table($table)->where('tenant_id', $tenantId)->delete();
            }

            $category = Category::create(['name' => 'General']);
            $owner = Owner::create(['name' => 'Shop']);
            Shop::create(['name' => $tenant->name]);
            Township::create(['name' => 'General']);
            PaymentType::createDefaults();
            foreach (['Pcs', 'Dz'] as $name) { Unit::create(['name' => $name]); }
            $suppliers = [];
            foreach ($catalog['items'] as $data) {
                $key = mb_strtolower($data['supplier']);
                $supplier = $suppliers[$key] ??= Supplier::create(['name' => $data['supplier']]);
                $item = Item::create([
                    'name' => $data['name'], 'code' => $data['code'], 'supplier_id' => $supplier->id,
                    'category_id' => $category->id, 'owner_id' => $owner->id, 'input_date' => $catalog['stock_date'],
                    'quantity' => 0, 'left_stock' => 0, 'each_price' => 0, 'total_cost_price' => 0,
                ]);
                // No conversion: a PDF row marked Dz with 60 means 60 Dz, as confirmed.
                $item->unitPrices()->whereHas('unit', fn ($q) => $q->where('name', $data['unit']))
                    ->update(['quantity' => $data['stock'], 'left_stock' => $data['stock']]);
                Stock::syncItem($item);
            }
            // Opening balances do not invent purchases, supplier debt or purchase/stock logs.
            DB::table('inventory_imports')->insert([
                'tenant_id' => $tenantId, 'source_key' => self::SOURCE_KEY,
                'source_sha256' => $catalog['source_sha256'], 'backup_path' => $backup, 'imported_at' => now(),
            ]);
            return ['already_imported' => false, 'items' => count($catalog['items']), 'suppliers' => count($suppliers),
                'stock' => self::totals($catalog['items']), 'backup_path' => $backup];
        }));
    }

    private static function backup(int $tenantId): string
    {
        $disk = Storage::disk('local');
        $disk->makeDirectory('eainoonar-backups');
        chmod($disk->path('eainoonar-backups'), 0700);
        $relative = 'eainoonar-backups/tenant-'.$tenantId.'-'.now()->format('Ymd-His').'-'.Str::lower(Str::random(8)).'.json.gz';
        $handle = gzopen($disk->path($relative), 'wb6');
        if ($handle === false) { throw new RuntimeException('Could not create the backup. Nothing has been deleted.'); }
        chmod($disk->path($relative), 0600);
        $write = static function (string $value) use ($handle): void {
            if (gzwrite($handle, $value) !== strlen($value)) { throw new RuntimeException('Backup write failed. Nothing has been deleted.'); }
        };
        try {
            $write('{"tenant_id":'.$tenantId.',"created_at":'.json_encode(now()->toIso8601String()).',"tables":{');
            foreach (self::TABLES as $tableIndex => $table) {
                $write(($tableIndex ? ',' : '').json_encode($table).':[');
                $first = true;
                DB::table($table)->where('tenant_id', $tenantId)->orderBy('id')->chunk(500, function ($rows) use ($write, &$first) {
                    foreach ($rows as $row) {
                        $write(($first ? '' : ',').json_encode($row, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
                        $first = false;
                    }
                });
                $write(']');
            }
            $write('}}');
        } catch (\Throwable $e) {
            gzclose($handle);
            throw $e;
        }
        if (! gzclose($handle)) { throw new RuntimeException('Backup could not be completed. Nothing has been deleted.'); }
        return $relative;
    }
}
