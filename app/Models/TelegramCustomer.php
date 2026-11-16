<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Someone who wrote to the shop's bot. mode: "bot" answers them, or "staff" (the bot stays quiet). */
class TelegramCustomer extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'chat_id', 'first_name', 'last_name', 'username', 'mode', 'mode_changed_by', 'mode_changed_at',
        'unread_count', 'last_message_at', 'last_message_preview', 'blocked_at',
    ];

    protected function casts(): array
    {
        return [
            'mode_changed_at' => 'datetime',
            'last_message_at' => 'datetime',
            'blocked_at' => 'datetime',
        ];
    }

    public function messages(): HasMany
    {
        return $this->hasMany(TelegramMessage::class);
    }

    public function getNameAttribute(): string
    {
        $name = trim($this->first_name . ' ' . $this->last_name);

        return $name !== '' ? $name : ($this->username ? '@' . $this->username : '#' . $this->chat_id);
    }

    public function staffAnswers(): bool
    {
        return $this->mode === 'staff';
    }
}
