<?php

namespace App\Support\Telegram;

use RuntimeException;

/** A Telegram API call that failed, with Telegram's error code and description. */
class TelegramError extends RuntimeException
{
    /** The customer blocked the bot, or the chat is gone. */
    public function isBlocked(): bool
    {
        return $this->getCode() === 403;
    }
}
