<?php

namespace App\Jobs;

use App\Models\TelegramBot;
use App\Models\TelegramMessage;
use App\Support\Telegram\ShopBot;
use App\Support\Tenancy;
use App\Support\Vision\PhotoMatcher;
use App\Support\Vision\VisionClient;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Cache;

class SearchTelegramPhoto implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;
    public int $timeout = 120;
    public bool $failOnTimeout = true;

    public function __construct(public int $tenantId, public int $botId, public int $messageId)
    {
        $this->onConnection('vision');
        $this->onQueue('vision');
    }

    public function handle(VisionClient $client, PhotoMatcher $matcher): void
    {
        Tenancy::runAs($this->tenantId, function () use ($client, $matcher) {
            Cache::lock('vision-chat:'.$this->tenantId.':'.$this->messageId, 150)->get(function () use ($client, $matcher) {
                $bot = TelegramBot::find($this->botId);
                $message = TelegramMessage::find($this->messageId);
                if ($bot && $message && ($message->meta['photo_search'] ?? null) === 'queued') {
                    (new ShopBot($bot))->answerPhoto($message, $client, $matcher);
                }
            });
        });
    }

    public function failed(?\Throwable $exception): void
    {
        Tenancy::runAs($this->tenantId, function () {
            $message = TelegramMessage::find($this->messageId);
            if ($message && in_array($message->meta['photo_search'] ?? null, ['queued', 'processing'], true)) {
                $message->update(['meta' => array_merge($message->meta ?? [], ['photo_search' => 'failed'])]);
            }
        });
    }
}
