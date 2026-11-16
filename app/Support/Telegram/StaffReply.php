<?php

namespace App\Support\Telegram;

use App\Models\TelegramBot;
use App\Models\TelegramCustomer;
use App\Models\TelegramMessage;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** A staff member answers a customer from the Chat page: text and / or a photo, through the shop's bot. */
class StaffReply
{
    /**
     * @throws TelegramError
     */
    public static function send(TelegramCustomer $customer, ?string $text, ?string $photoContents = null, ?TelegramApi $api = null): TelegramMessage
    {
        $bot = TelegramBot::current();
        $api ??= new TelegramApi($bot->token);
        $text = trim((string) $text);

        try {
            if ($photoContents !== null) {
                $sent = $api->sendPhoto($customer->chat_id, $photoContents, 'photo.jpg', $text !== '' ? $text : null);
                $path = 'telegram/' . $customer->tenant_id . '/' . Str::uuid() . '.jpg';
                Storage::disk('local')->put($path, $photoContents);
            } else {
                $sent = $api->sendMessage($customer->chat_id, $text);
                $path = null;
            }
        } catch (TelegramError $e) {
            if ($e->isBlocked()) {
                $customer->forceFill(['blocked_at' => now()])->save();
            }
            throw $e;
        }

        $customer->forceFill([
            'last_message_at' => now(),
            'last_message_preview' => Str::limit(($path ? '📷 ' : '') . $text, 80),
        ])->save();

        return TelegramMessage::create([
            'telegram_customer_id' => $customer->id,
            'direction' => 'out',
            'sender' => 'staff',
            'user_id' => auth()->id(),
            'type' => $path ? 'photo' : 'text',
            'text' => $text !== '' ? $text : null,
            'photo_path' => $path,
            'telegram_message_id' => $sent['message_id'] ?? null,
        ]);
    }
}
