<?php

namespace App\Support;

use App\Models\Item;
use App\Models\ItemPhoto;
use App\Models\PlatformAiSetting;
use App\Support\Vision\ItemPhotoStore;
use App\Support\Vision\VisionClient;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class HouseholdDemoPhotos
{
    public static function validateImage(string $bytes): void
    {
        $info = @getimagesizefromstring($bytes);
        if (! $info || ($info['mime'] ?? '') !== 'image/jpeg' || strlen($bytes) > VisionClient::MAX_BYTES
            || min($info[0], $info[1]) < 64 || max($info[0], $info[1]) > 8000) {
            throw new RuntimeException('The source did not return a supported JPEG photo under 4 MB.');
        }
    }

    public function import(array $sample, Item $item, bool $index, bool $refresh = false): ?ItemPhoto
    {
        abort_unless(Tenancy::owns($item) && $item->code === $sample['code'], 403);
        $path = 'items/demo-household-'.$item->tenant_id.'-'.$item->code.'.jpg';
        $disk = Storage::disk('public');
        if ($refresh || ! $disk->exists($path)) {
            if (! str_starts_with($sample['image_url'], 'https://upload.wikimedia.org/wikipedia/commons/')) {
                throw new RuntimeException('Only the fixed Wikimedia demo sources are supported.');
            }
            $response = Http::connectTimeout(5)->timeout(30)->retry(2, 750)
                ->withUserAgent('SmartWearHouseholdDemo/1.0 (https://github.com/SawHtutNaing/livesell)')
                ->withOptions(['allow_redirects' => false])->get($sample['image_url']);
            if (! $response->successful()) {
                throw new RuntimeException('The demo photo could not be downloaded.');
            }
            $bytes = $response->body();
            static::validateImage($bytes);
            if (! $disk->put($path, $bytes)) {
                throw new RuntimeException('The downloaded photo could not be saved.');
            }
        } else {
            static::validateImage($disk->get($path));
        }
        $item->update(['image' => $path]);
        if (! $index) {
            return null;
        }
        $store = app(ItemPhotoStore::class);
        $photo = $store->add($item, new UploadedFile($disk->path($path), basename($path), 'image/jpeg', null, true));
        if ($photo->status === 'failed'
            || ($photo->status === 'ready' && $photo->model !== PlatformAiSetting::current()->vision_model)) {
            $store->retry($photo);
        }

        return $photo->fresh();
    }
}
