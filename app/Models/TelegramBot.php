<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

/** A shop's own Telegram bot (made with @BotFather) and what it shows customers. */
class TelegramBot extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'token', 'username', 'bot_name', 'webhook_secret', 'connected_at', 'last_update_at', 'last_from_name',
        'price_level', 'show_quantity', 'welcome_text', 'contact_phone', 'contact_text', 'ai_enabled',
    ];

    protected $hidden = ['token', 'webhook_secret'];

    protected function casts(): array
    {
        return [
            'token' => 'encrypted',
            'connected_at' => 'datetime',
            'last_update_at' => 'datetime',
            'show_quantity' => 'boolean',
            'ai_enabled' => 'boolean',
        ];
    }

    public function isConnected(): bool
    {
        return $this->connected_at !== null && filled($this->token);
    }

    /** The current shop's bot settings (one row per shop). */
    public static function current(): self
    {
        return static::firstOrCreate([]);
    }
}
