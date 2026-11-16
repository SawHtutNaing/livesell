<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One message of a bot conversation: from the customer (in), or from the bot / a staff member (out). */
class TelegramMessage extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'telegram_customer_id', 'direction', 'sender', 'user_id', 'type', 'text', 'photo_path', 'telegram_message_id', 'meta',
    ];

    protected function casts(): array
    {
        return ['meta' => 'array'];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(TelegramCustomer::class, 'telegram_customer_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
