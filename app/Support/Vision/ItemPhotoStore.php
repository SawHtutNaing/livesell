<?php

namespace App\Support\Vision;

use App\Jobs\IndexItemPhoto;
use App\Models\Item;
use App\Models\ItemPhoto;
use App\Support\Tenancy;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ItemPhotoStore
{
    public const MAX_PHOTOS = 20;

    public function add(Item $item, UploadedFile $file): ItemPhoto
    {
        abort_unless(Tenancy::id() && (int) $item->tenant_id === Tenancy::id(), 403);
        Validator::make(['photo' => $file], [
            'photo' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png', 'max:4096',
                'dimensions:min_width=64,min_height=64,max_width=8000,max_height=8000'],
        ])->validate();
        $hash = hash_file('sha256', $file->getRealPath());

        return DB::transaction(function () use ($item, $file, $hash) {
            Item::whereKey($item->id)->lockForUpdate()->firstOrFail();
            if ($existing = ItemPhoto::where('item_id', $item->id)->where('sha256', $hash)->first()) {
                return $existing;
            }
            if (ItemPhoto::where('item_id', $item->id)->count() >= self::MAX_PHOTOS) {
                throw ValidationException::withMessages(['photos' => __('An item can have up to 20 reference photos.')]);
            }
            $mime = $file->getMimeType();
            [$width, $height] = getimagesize($file->getRealPath());
            $path = $file->storeAs('vision/items/'.$item->tenant_id.'/'.$item->id,
                Str::uuid().($mime === 'image/png' ? '.png' : '.jpg'), 'local');
            if (! $path) {
                throw ValidationException::withMessages(['photos' => __('The photo could not be saved. Please try again.')]);
            }
            try {
                $photo = ItemPhoto::create(['item_id' => $item->id, 'path' => $path, 'mime' => $mime,
                    'sha256' => $hash, 'width' => $width, 'height' => $height]);
            } catch (\Throwable $e) {
                Storage::disk('local')->delete($path);
                throw $e;
            }
            $this->dispatch($photo);

            return $photo;
        });
    }

    public function retry(ItemPhoto $photo): void
    {
        abort_unless(Tenancy::id() && (int) $photo->tenant_id === Tenancy::id(), 403);
        if (in_array($photo->status, ['pending', 'processing'], true)) {
            return;
        }
        $photo->forceFill(['status' => 'pending', 'vector' => null, 'model' => null, 'error_code' => null,
            'quality' => null, 'indexed_at' => null])->save();
        $this->dispatch($photo);
    }

    private function dispatch(ItemPhoto $photo): void
    {
        try {
            IndexItemPhoto::dispatch((int) $photo->tenant_id, (int) $photo->id);
        } catch (\Throwable) {
            $photo->forceFill(['status' => 'failed', 'error_code' => 'queue'])->save();
        }
    }
}
