<?php

namespace App\Jobs;

use App\Models\ItemPhoto;
use App\Models\PlatformAiSetting;
use App\Support\Tenancy;
use App\Support\Vision\VisionClient;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;

class IndexItemPhoto implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;
    public int $timeout = 120;
    public bool $failOnTimeout = true;

    public function __construct(public int $tenantId, public int $photoId)
    {
        $this->onConnection('vision');
        $this->onQueue('vision');
    }

    public function handle(VisionClient $client): void
    {
        Tenancy::runAs($this->tenantId, function () use ($client) {
            Cache::lock('vision-index:'.$this->tenantId.':'.$this->photoId, 150)->get(function () use ($client) {
                $photo = ItemPhoto::find($this->photoId);
                if (! $photo || $photo->status !== 'pending') {
                    return;
                }
                if (! VisionClient::available($this->tenantId)) {
                    $photo->forceFill(['status' => 'failed', 'error_code' => 'disabled'])->save();
                    return;
                }
                $limit = 'vision-embed:'.$this->tenantId;
                if (RateLimiter::tooManyAttempts($limit, 30)) {
                    $photo->forceFill(['status' => 'failed', 'error_code' => 'rate'])->save();
                    return;
                }
                RateLimiter::hit($limit, 60);
                $photo->forceFill(['status' => 'processing', 'error_code' => null])->save();
                try {
                    $bytes = Storage::disk('local')->get($photo->path);
                    if (! is_string($bytes)) {
                        throw new \RuntimeException;
                    }
                    $result = $client->embed($bytes, $photo->mime, PlatformAiSetting::current());
                    $photo = $photo->fresh();
                    if (! $photo) {
                        return;
                    }
                    if (! VisionClient::available($this->tenantId)
                        || PlatformAiSetting::current()->vision_model !== $result['model']) {
                        $photo->forceFill(['status' => 'failed', 'error_code' => 'disabled'])->save();
                        return;
                    }
                    $poor = $result['quality']['blurry'] || $result['quality']['too_dark'];
                    $photo->forceFill([
                        'status' => $poor ? 'failed' : 'ready', 'error_code' => $poor ? 'quality' : null,
                        'model' => $result['model'], 'vector' => $poor ? null : $result['vector'],
                        'quality' => $result['quality'], 'indexed_at' => $poor ? null : now(),
                    ])->save();
                } catch (\Throwable) {
                    $photo?->fresh()?->forceFill(['status' => 'failed', 'error_code' => 'connection'])->save();
                }
            });
        });
    }

    public function failed(?\Throwable $exception): void
    {
        Tenancy::runAs($this->tenantId, function () {
            $photo = ItemPhoto::find($this->photoId);
            if ($photo && in_array($photo->status, ['pending', 'processing'], true)) {
                $photo->forceFill(['status' => 'failed', 'error_code' => 'worker'])->save();
            }
        });
    }
}
