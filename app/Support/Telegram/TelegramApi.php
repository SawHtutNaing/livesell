<?php

namespace App\Support\Telegram;

use Illuminate\Support\Facades\Http;
use RuntimeException;

/** The Telegram Bot API for one bot (https://core.telegram.org/bots/api). */
class TelegramApi
{
    public const BASE = 'https://api.telegram.org';

    public function __construct(private string $token)
    {
    }

    /** Call a method; returns its "result", or throws with Telegram's description. */
    public function call(string $method, array $params = []): mixed
    {
        $res = Http::timeout(15)->asJson()->post(self::BASE . "/bot{$this->token}/{$method}", $params);
        $json = $res->json() ?? [];

        if (! $res->successful() || ! ($json['ok'] ?? false)) {
            throw new TelegramError($json['description'] ?? ('HTTP ' . $res->status()), (int) ($json['error_code'] ?? $res->status()));
        }

        return $json['result'] ?? null;
    }

    public function getMe(): array
    {
        return $this->call('getMe');
    }

    public function sendMessage(int|string $chatId, string $text, ?array $buttons = null): array
    {
        return $this->call('sendMessage', array_filter([
            'chat_id' => $chatId,
            'text' => $text,
            'reply_markup' => $buttons ? ['inline_keyboard' => $buttons] : null,
        ]));
    }

    public function editMessageText(int|string $chatId, int $messageId, string $text, ?array $buttons = null): mixed
    {
        return $this->call('editMessageText', array_filter([
            'chat_id' => $chatId,
            'message_id' => $messageId,
            'text' => $text,
            'reply_markup' => $buttons ? ['inline_keyboard' => $buttons] : null,
        ]));
    }

    public function sendChatAction(int|string $chatId, string $action = 'typing'): void
    {
        try {
            $this->call('sendChatAction', ['chat_id' => $chatId, 'action' => $action]);
        } catch (\Throwable) {
            // only a "typing…" hint
        }
    }

    public function answerCallbackQuery(string $id, ?string $text = null): void
    {
        try {
            $this->call('answerCallbackQuery', array_filter(['callback_query_id' => $id, 'text' => $text]));
        } catch (\Throwable) {
        }
    }

    /** Send a photo (file contents) with an optional caption. */
    public function sendPhoto(int|string $chatId, string $contents, string $filename = 'photo.jpg', ?string $caption = null): array
    {
        $res = Http::timeout(30)
            ->attach('photo', $contents, $filename)
            ->post(self::BASE . "/bot{$this->token}/sendPhoto", array_filter(['chat_id' => $chatId, 'caption' => $caption]));
        $json = $res->json() ?? [];
        if (! $res->successful() || ! ($json['ok'] ?? false)) {
            throw new TelegramError($json['description'] ?? ('HTTP ' . $res->status()), (int) ($json['error_code'] ?? $res->status()));
        }

        return $json['result'];
    }

    /** Download a file the customer sent (photo), by its file_id. */
    public function download(string $fileId): string
    {
        $file = $this->call('getFile', ['file_id' => $fileId]);
        $res = Http::timeout(30)->get(self::BASE . "/file/bot{$this->token}/" . ($file['file_path'] ?? ''));
        if (! $res->successful()) {
            throw new TelegramError('Could not download the file', $res->status());
        }

        return $res->body();
    }
}
