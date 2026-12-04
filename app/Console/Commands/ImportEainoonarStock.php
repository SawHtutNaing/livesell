<?php

namespace App\Console\Commands;

use App\Models\Tenant;
use App\Support\EainoonarStock;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Throwable;

class ImportEainoonarStock extends Command
{
    protected $signature = 'app:eainoonar-stock {--tenant= : Shop account ID; optional when there is only one} {--reset : Back up and replace business data with the reviewed stock} {--yes : Confirm the reset without an interactive prompt}';
    protected $description = 'Preview or apply the Eain Noonar 21 November opening inventory';

    public function handle(): int
    {
        try {
            $catalog = EainoonarStock::catalog();
            $this->table(['Items', 'Suppliers', 'Dz stock', 'Pcs stock'], [[count($catalog['items']),
                count(array_unique(array_map(fn ($row) => mb_strtolower($row['supplier']), $catalog['items']))), 2954, 3755]]);
            $id = $this->option('tenant');
            if ($id !== null && (! ctype_digit((string) $id) || (int) $id < 1)) {
                $this->error('Enter a valid --tenant ID.'); return self::FAILURE;
            }
            if ($id === null && Tenant::count() !== 1) {
                $this->table(['Shop account ID', 'Name'], Tenant::orderBy('id')->get(['id', 'name'])->toArray());
                $this->error('Select one shop account using --tenant=ID. No data changed.'); return self::FAILURE;
            }
            $tenant = $id === null ? Tenant::firstOrFail() : Tenant::findOrFail((int) $id);
            $this->info("Target: {$tenant->name} (ID {$tenant->id})");
            if (EainoonarStock::imported($tenant->id)) {
                $this->info('This stock was already imported. No data changed.'); return self::SUCCESS;
            }
            if (! $this->option('reset')) {
                $this->info('Preview only. Add --reset to back up, reset and import.'); return self::SUCCESS;
            }
            $this->warn('Deletes this shop account\'s business data, including items, invoices, customers, purchases, supplier payments and expenses. Keeps login accounts and settings.');
            if (! $this->option('yes') && $this->ask('Type RESET to apply') !== 'RESET') {
                $this->info('Cancelled. No data changed.'); return self::SUCCESS;
            }
            $wasDown = app()->isDownForMaintenance();
            if (! $wasDown) { Artisan::call('down', ['--retry' => 30]); }
            try { $result = EainoonarStock::resetAndImport($tenant->id); }
            finally { if (! $wasDown) { Artisan::call('up'); } }
            if ($result['already_imported']) {
                $this->info('This stock was already imported. No data changed.'); return self::SUCCESS;
            }
            $this->info("Imported {$result['items']} items and {$result['suppliers']} suppliers; 2,954 Dz and 3,755 Pcs.");
            $this->line('Private backup: '.\Illuminate\Support\Facades\Storage::disk('local')->path($result['backup_path']));
            $this->info('Invoices, customers, purchases and transaction logs are now empty.');
            return self::SUCCESS;
        } catch (Throwable $e) {
            $this->error($e->getMessage());
            return self::FAILURE;
        }
    }
}
