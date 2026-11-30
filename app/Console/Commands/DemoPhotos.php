<?php

namespace App\Console\Commands;

use App\Models\Item;
use App\Models\Tenant;
use App\Support\HouseholdDemoData;
use App\Support\HouseholdDemoPhotos;
use App\Support\Tenancy;
use App\Support\Vision\VisionClient;
use Illuminate\Console\Command;

class DemoPhotos extends Command
{
    protected $signature = 'app:demo-photos {tenant : Household demo tenant ID} {--index : Also queue photos for Lambda indexing} {--refresh : Download the source photos again}';

    protected $description = 'Download the five household demo photos and optionally queue their vectors';

    public function handle(HouseholdDemoPhotos $photos): int
    {
        $tenant = Tenant::find($this->argument('tenant'));
        if (! $tenant || $tenant->demo_profile !== 'household') {
            $this->error('Choose the household demo for this shop in /tenants first.');
            return self::FAILURE;
        }
        $index = (bool) $this->option('index');
        if ($index && ! VisionClient::available((int) $tenant->id)) {
            $this->error('Enable Telegram and AI for the shop, and save/enable Lambda photo search in AI Settings first.');
            return self::FAILURE;
        }

        return Tenancy::runAs($tenant->id, function () use ($tenant, $photos, $index) {
            $catalog = HouseholdDemoData::catalog();
            $items = Item::whereIn('code', array_column($catalog, 'code'))->get()->keyBy('code');
            if ($items->count() !== count($catalog)) {
                $this->error('Some household demo items are missing. No photos were downloaded.');
                return self::FAILURE;
            }
            $failed = 0;
            foreach ($catalog as $sample) {
                try {
                    $photo = $photos->import($sample, $items[$sample['code']], $index, (bool) $this->option('refresh'));
                    $this->line($sample['code'].': '.($photo ? $photo->status : 'downloaded'));
                } catch (\Throwable) {
                    $failed++;
                    $this->error($sample['code'].': could not save/download the photo. Check network access and storage permissions, then rerun.');
                }
            }
            $this->info('Photo credits and source links: docs/HOUSEHOLD_DEMO.md');
            if ($index) {
                $this->info('Run the vision worker and wait for Ready to search in Items → Photos / AI.');
            } else {
                $this->info('To build vectors: php artisan app:demo-photos '.$tenant->id.' --index');
            }

            return $failed ? self::FAILURE : self::SUCCESS;
        });
    }
}
