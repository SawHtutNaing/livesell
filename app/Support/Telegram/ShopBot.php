<?php

namespace App\Support\Telegram;

use App\Models\Item;
use App\Models\ItemUnit;
use App\Models\Setting;
use App\Models\TelegramBot;
use App\Models\TelegramCustomer;
use App\Models\TelegramMessage;
use App\Support\ItemSizes;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Answers one Telegram update for a shop's bot (run inside the shop: Tenancy::runAs).
 *
 * Prices and stock come from the shop's data and are put into fixed Burmese replies by code;
 * nothing here makes up a price. Every message, both ways, is kept for the Chat page.
 * When staff answer a customer (mode "staff") the bot stays quiet for that customer.
 */
class ShopBot
{
    public const PER_MINUTE = 10;

    private TelegramApi $api;

    public function __construct(private TelegramBot $bot, ?TelegramApi $api = null)
    {
        $this->api = $api ?? new TelegramApi($bot->token);
    }

    public function handle(array $update): void
    {
        if (isset($update['callback_query'])) {
            $this->handleButton($update['callback_query']);
        } elseif (isset($update['message'])) {
            $message = $update['message'];
            if (isset($message['photo'], $message['message_id'], $message['chat']['id'])) {
                $key = 'vision-incoming:'.$this->bot->tenant_id.':'.$this->bot->id.':'.$message['chat']['id'].':'.$message['message_id'];
                \Illuminate\Support\Facades\Cache::lock($key, 90)->get(fn () => $this->handleMessage($message));
            } else {
                $this->handleMessage($message);
            }
        }
    }

    // ------------------------------------------------------------ incoming

    private function handleMessage(array $message): void
    {
        // Private chats only (not groups or channels)
        if (($message['chat']['type'] ?? '') !== 'private') {
            return;
        }

        $customer = $this->customer($message['chat'], $message['from'] ?? []);
        $text = trim((string) ($message['text'] ?? $message['caption'] ?? ''));
        $type = isset($message['photo']) ? 'photo' : (isset($message['text']) ? 'text' : 'other');

        if ($type === 'photo' && isset($message['message_id']) && TelegramMessage::where('telegram_customer_id', $customer->id)
            ->where('direction', 'in')->where('type', 'photo')->where('telegram_message_id', $message['message_id'])->exists()) {
            return;
        }
        $incoming = $this->logIncoming($customer, $type, $text, $message);

        if ($customer->staffAnswers() || $this->tooMany($customer)) {
            return;
        }

        if ($type === 'photo') {
            $settings = \App\Models\PlatformAiSetting::current();
            if ($incoming->photo_path && $this->photoAllowed()
                && app(\App\Support\Vision\PhotoMatcher::class)->hasReferences($settings->vision_model)) {
                $searchingId = $this->sendRaw($customer, '📷 ပုံနဲ့ရှာနေပါတယ်… ခဏစောင့်ပေးပါ။');
                $incoming->update(['meta' => array_merge($incoming->meta ?? [], [
                    'photo_search' => 'queued', 'searching_id' => $searchingId,
                ])]);
                try {
                    \App\Jobs\SearchTelegramPhoto::dispatch((int) $this->bot->tenant_id, (int) $this->bot->id, (int) $incoming->id);
                } catch (\Throwable) {
                    $incoming->update(['meta' => array_merge($incoming->meta ?? [], ['photo_search' => 'failed'])]);
                    $this->finish($customer, $searchingId, 'လောလောဆယ် ပုံနဲ့ရှာမပေးနိုင်သေးပါ။ ပစ္စည်းနာမည်ကို ရိုက်ပြီး မေးပေးပါ။',
                        $this->contactRow(), ['reply' => 'photo_unavailable', 'resolved_by' => 'none']);
                }
            } else {
                $this->send($customer, "📷 ပုံရပါပြီ၊ ကျေးဇူးပါ။\nဝန်ထမ်းက ကြည့်ပြီး ပြန်ဖြေပေးပါမယ်။ ချက်ချင်းသိချင်ရင် ပစ္စည်းနာမည်ကို ရိုက်ပြီး မေးပေးပါ။", $this->contactRow(), ['reply' => 'photo']);
            }
            return;
        }
        if ($type !== 'text' || $text === '') {
            $this->send($customer, 'ပစ္စည်းနာမည်ကို စာနဲ့ ရိုက်ပြီး မေးပေးပါ။ ဥပမာ — ' . $this->exampleName(), $this->contactRow(), ['reply' => 'other']);
            return;
        }

        if (str_starts_with($text, '/start') || $this->isGreeting($text)) {
            $this->send($customer, $this->welcome(), $this->contactRow(), ['reply' => 'welcome']);
            return;
        }

        $this->answerQuestion($customer, $text);
    }

    private function photoAllowed(): bool
    {
        $bot = $this->bot->fresh();
        return $bot && $bot->isConnected() && $bot->ai_enabled
            && \App\Support\Vision\VisionClient::available((int) $bot->tenant_id);
    }

    public function answerPhoto(TelegramMessage $message, \App\Support\Vision\VisionClient $client, \App\Support\Vision\PhotoMatcher $matcher): void
    {
        if ((int) $message->tenant_id !== (int) $this->bot->tenant_id
            || \App\Support\Tenancy::id() !== (int) $this->bot->tenant_id
            || $message->direction !== 'in' || $message->type !== 'photo'
            || ($message->meta['photo_search'] ?? null) !== 'queued') {
            return;
        }
        $customer = $message->customer;
        $update = function (string $status) use ($message) {
            $message->fresh()?->update(['meta' => array_merge($message->meta ?? [], ['photo_search' => $status])]);
        };
        if (! $customer || $customer->staffAnswers() || $customer->blocked_at || ! $this->photoAllowed()) {
            $update('skipped');
            return;
        }
        $update('processing');
        $searchingId = $message->meta['searching_id'] ?? null;
        $settings = \App\Models\PlatformAiSetting::current();
        $limit = 'vision-embed:'.$this->bot->tenant_id;
        try {
            if (RateLimiter::tooManyAttempts($limit, 30)) {
                throw new \App\Support\Vision\VisionException;
            }
            RateLimiter::hit($limit, 60);
            if (! $message->photo_path || ! Storage::disk('local')->exists($message->photo_path)) {
                throw new \App\Support\Vision\VisionException;
            }
            $bytes = Storage::disk('local')->get($message->photo_path);
            $mime = is_string($bytes) ? (@getimagesizefromstring($bytes)['mime'] ?? '') : '';
            $result = $client->embed((string) $bytes, $mime, $settings);
            $freshCustomer = $customer->fresh();
            if (! $freshCustomer || $freshCustomer->staffAnswers() || ! $this->photoAllowed()
                || \App\Models\PlatformAiSetting::current()->vision_model !== $result['model']) {
                $update('skipped');
                return;
            }
            if ($result['quality']['too_dark'] || $result['quality']['blurry']) {
                $this->finish($freshCustomer, $searchingId,
                    'ပုံက မှောင်နေတာ သို့မဟုတ် ဝါးနေတာကြောင့် သေချာမရှာနိုင်သေးပါ။ အလင်းကောင်းကောင်းမှာ ပစ္စည်းကို ငြိမ်ငြိမ်ထားပြီး ပြန်ရိုက်ပို့ပေးပါ။',
                    $this->contactRow(), ['reply' => 'photo_quality', 'resolved_by' => 'vision']);
                $update('done');
                return;
            }
            $found = $matcher->match($result['vector'], \App\Models\PlatformAiSetting::current());
            $matches = $found['matches'];
            $meta = ['resolved_by' => 'vision', 'image_model' => $result['model'], 'similarity' => $found['score'],
                'item_ids' => $matches->pluck('id')->all()];
            if ($found['certain'] && $matches->count() === 1) {
                $this->finish($freshCustomer, $searchingId,
                    "ပုံနဲ့ အနီးစပ်ဆုံး တွေ့တဲ့ပစ္စည်းပါ။\n\n".$this->itemReply($matches->first()),
                    $this->contactRow(), ['reply' => 'item'] + $meta);
            } elseif ($matches->isNotEmpty()) {
                $buttons = $matches->map(fn ($item) => [['text' => Str::limit($item->name, 40), 'callback_data' => 'i:'.$item->id]])->all();
                $this->finish($freshCustomer, $searchingId, 'ပုံနဲ့ ဆင်တူတဲ့ပစ္စည်းတွေ တွေ့ပါတယ်။ ဘယ်ပစ္စည်းလဲ ရွေးပေးပါ။',
                    [...$buttons, ...$this->contactRow()], ['reply' => 'choose'] + $meta);
            } else {
                $this->finish($freshCustomer, $searchingId,
                    'ဒီပုံနဲ့ ကိုက်ညီတဲ့ပစ္စည်းကို မတွေ့သေးပါ။ ပစ္စည်းနာမည်နဲ့ မေးကြည့်ပါ၊ ဒါမှမဟုတ် ပုံတစ်ပုံ ထပ်ပို့ပေးပါ။',
                    $this->contactRow(), ['reply' => 'photo_not_found'] + $meta);
            }
            $update('done');
        } catch (\Throwable) {
            $freshCustomer = $customer->fresh();
            if ($freshCustomer && ! $freshCustomer->staffAnswers() && $this->photoAllowed()) {
                $this->finish($freshCustomer, $searchingId,
                    'လောလောဆယ် ပုံနဲ့ရှာမပေးနိုင်သေးပါ။ ပစ္စည်းနာမည်ကို ရိုက်ပြီး မေးပေးပါ၊ ဒါမှမဟုတ် ဆိုင်ကို ဆက်သွယ်ပါ။',
                    $this->contactRow(), ['reply' => 'photo_unavailable', 'resolved_by' => 'none']);
            }
            $update('failed');
        }
    }

    private function handleButton(array $query): void
    {
        $this->api->answerCallbackQuery($query['id']);
        $chat = $query['message']['chat'] ?? null;
        if (! $chat || ($chat['type'] ?? '') !== 'private') {
            return;
        }

        $customer = $this->customer($chat, $query['from'] ?? []);
        $data = (string) ($query['data'] ?? '');
        $this->logIncoming($customer, 'text', $this->buttonLabel($query), ['button' => $data]);

        if ($customer->staffAnswers() || $this->tooMany($customer)) {
            return;
        }

        if ($data === 'c') {
            $this->send($customer, $this->contactText(), null, ['reply' => 'contact']);
        } elseif (preg_match('/^i:(\d+)$/', $data, $m) && ($item = Item::find((int) $m[1]))) {
            $this->send($customer, $this->itemReply($item), $this->contactRow(), ['reply' => 'item', 'item_ids' => [$item->id]]);
        }
    }

    // ------------------------------------------------------------ answers

    private function answerQuestion(TelegramCustomer $customer, string $text): void
    {
        // "Searching…" first; the answer then replaces it
        $this->api->sendChatAction($customer->chat_id);
        $searching = $this->sendRaw($customer, '🔍 ရှာနေပါတယ်… ခဏစောင့်ပေးပါ');

        $found = ItemFinder::search($text);
        $matches = $found['matches'];
        $resolvedBy = 'search';
        $aiMeta = [];

        if ($matches->isEmpty() && ($intent = app(\App\Support\Ai\TelegramIntent::class)->extract($this->bot, $text))) {
            if ($customer->fresh()?->staffAnswers()) {
                return;
            }
            $aiMeta = ['ai_provider' => $intent['provider']];
            if (in_array($intent['intent'], ['greeting', 'contact'], true)) {
                $reply = $intent['intent'] === 'greeting' ? $this->welcome() : $this->contactText();
                $this->finish($customer, $searching, $reply, $this->contactRow(), ['reply' => $intent['intent'], 'resolved_by' => 'ai'] + $aiMeta);
                return;
            }
            if (in_array($intent['intent'], ['price', 'availability'], true)) {
                foreach ($intent['items'] as $name) {
                    $matches = $matches->merge(ItemFinder::search($name)['matches']);
                }
                $matches = $matches->unique('id')->take(5)->values();
                $resolvedBy = 'ai';
            }
        }

        if ($matches->count() === 1) {
            $item = $matches->first();
            $this->finish($customer, $searching, $this->itemReply($item), $this->contactRow(), ['reply' => 'item', 'resolved_by' => $resolvedBy, 'item_ids' => [$item->id]] + $aiMeta);
        } elseif ($matches->count() > 1) {
            $buttons = $matches->map(fn ($i) => [['text' => Str::limit($i->name, 40), 'callback_data' => 'i:' . $i->id]])->all();
            $this->finish($customer, $searching, '🔍 ဒီပစ္စည်းတွေ တွေ့ပါတယ်။ ဘယ်ဟာကို မေးတာလဲ?', [...$buttons, ...$this->contactRow()],
                ['reply' => 'choose', 'resolved_by' => $resolvedBy, 'item_ids' => $matches->pluck('id')->all()] + $aiMeta);
        } elseif ($found['query'] === '') {
            $this->finish($customer, $searching, 'ဘယ်ပစ္စည်းအကြောင်း မေးချင်တာလဲ? ပစ္စည်းနာမည် ရိုက်ပေးပါ။ ဥပမာ — ' . $this->exampleName(), $this->contactRow(), ['reply' => 'ask_name']);
        } else {
            $buttons = $found['suggestions']->map(fn ($i) => [['text' => 'ဒါလား — ' . Str::limit($i->name, 32), 'callback_data' => 'i:' . $i->id]])->all();
            $this->finish($customer, $searching,
                "😔 “{$found['query']}” ကို ဆိုင်စာရင်းထဲမှာ မတွေ့ပါ။\n" . ($buttons ? 'ဒီထဲမှာ ပါလား?' : 'ပစ္စည်းနာမည်ကို ပြန်ရိုက်ကြည့်ပါ၊ ဒါမှမဟုတ် ဆိုင်ကို ဆက်သွယ်ပါ။'),
                [...$buttons, ...$this->contactRow()], ['reply' => 'not_found', 'resolved_by' => 'none', 'suggested' => $found['suggestions']->pluck('id')->all()]);
        }
    }

    /**
     * The fixed reply for one item: name, price at the shop's chosen level, and in / out of stock
     * (per size for items with sizes). Numbers come from the database only.
     */
    public function itemReply(Item $item): string
    {
        $unitId = $this->priceUnitId();
        $lines = ['🛍 ' . $item->name];

        if (! $item->has_variants) {
            $price = $this->itemPrice($item, $unitId);
            $lines[] = '💰 ' . $this->money($price);
            $lines[] = $this->stockText((int) $item->left_stock);

            return implode("\n", $lines);
        }

        $sizes = $item->variants()->with('prices')->where('active', true)
            ->where(fn ($q) => $q->where('is_default', false)->orWhere('left_stock', '>', 0))
            ->get();
        $rows = $sizes->map(fn ($v) => [
            'label' => $v->is_default ? 'ဆိုဒ်မပါ' : $v->label,
            'stock' => (int) $v->left_stock,
            'price' => $unitId ? ($v->priceFor($unitId) ?? $this->itemPrice($item, $unitId)) : null,
        ]);

        $prices = $rows->pluck('price')->filter(fn ($p) => $p !== null)->unique();
        $samePrice = $prices->count() <= 1;
        $lines[] = '💰 ' . ($samePrice ? $this->money($prices->first()) : $this->money($prices->min()) . ' – ' . $this->money($prices->max()));
        $lines[] = '';
        $lines[] = 'ဆိုဒ်များ —';
        foreach ($rows as $row) {
            $stock = $row['stock'] > 0
                ? '✅' . ($this->bot->show_quantity ? " ({$row['stock']})" : '')
                : '❌ ကုန်နေပါတယ်';
            $lines[] = "{$row['label']}  {$stock}" . (! $samePrice && $row['price'] !== null ? ' — ' . $this->money($row['price']) : '');
        }
        if ($rows->isEmpty()) {
            $lines[] = '❌ လောလောဆယ် ကုန်နေပါတယ်';
        }

        return implode("\n", $lines);
    }

    private function stockText(int $stock): string
    {
        if ($stock <= 0) {
            return '❌ လောလောဆယ် ကုန်နေပါတယ်';
        }

        return '✅ ရှိပါတယ်' . ($this->bot->show_quantity ? " ({$stock} ခု)" : '');
    }

    /** The unit of the price level the shop shows customers (retail by default). */
    private function priceUnitId(): ?int
    {
        $levels = ItemSizes::priceUnits()->keyBy('level');

        return ($levels[$this->bot->price_level] ?? $levels['retail'] ?? null)?->id;
    }

    private function itemPrice(Item $item, ?int $unitId): ?float
    {
        $price = $unitId ? ItemUnit::where('item_id', $item->id)->where('unit_id', $unitId)->value('price') : null;
        if ($price === null) {
            // not sold at that level: the retail price
            $retail = ItemSizes::priceUnits()->firstWhere('level', 'retail')?->id;
            $price = $retail ? ItemUnit::where('item_id', $item->id)->where('unit_id', $retail)->value('price') : null;
        }

        return $price === null ? null : (float) $price;
    }

    private function money(?float $amount): string
    {
        return $amount === null ? 'ဈေးနှုန်းကို ဆိုင်ကို မေးပါ' : number_format($amount) . ' ကျပ်';
    }

    private function welcome(): string
    {
        $shop = Setting::query()->value('shop_name_title_one') ?: 'ဆိုင်';
        $text = trim((string) $this->bot->welcome_text);

        return $text !== '' ? $text : "မင်္ဂလာပါ 🙏 {$shop} မှ ကြိုဆိုပါတယ်။\n\nပစ္စည်းနာမည်ကို ရိုက်ပြီး ဈေးနှုန်းနဲ့ ရှိ/မရှိ မေးနိုင်ပါတယ်။\nဥပမာ — " . $this->exampleName();
    }

    private function contactText(): string
    {
        $phone = trim((string) ($this->bot->contact_phone ?: Setting::query()->value('phone_number')));
        $extra = trim((string) $this->bot->contact_text);
        if ($phone === '' && $extra === '') {
            return 'ဆိုင်ကို ဒီ chat ကနေပဲ စာရေးပြီး ဆက်သွယ်နိုင်ပါတယ်။';
        }

        return trim("📞 ဆက်သွယ်ရန်\n" . ($phone !== '' ? $phone . "\n" : '') . $extra);
    }

    private function contactRow(): array
    {
        return [[['text' => '📞 ဆက်သွယ်ရန်', 'callback_data' => 'c']]];
    }

    private function exampleName(): string
    {
        return Item::query()->orderBy('id')->value('name') ?? 'Honda Wave ဘရိတ်ပြား';
    }

    private function isGreeting(string $text): bool
    {
        $t = mb_strtolower(trim(MyanmarText::normalize($text), " !?။"));

        return in_array($t, ['hi', 'hello', 'hey', 'မင်္ဂလာပါ', 'မင်္ဂလာပါခင်ဗျာ', 'မင်္ဂလာပါရှင့်', 'ဟိုင်း', 'ဟယ်လို'], true);
    }

    // ------------------------------------------------------------ customers, logs, sending

    private function customer(array $chat, array $from): TelegramCustomer
    {
        $customer = TelegramCustomer::firstOrNew(['chat_id' => $chat['id']]);
        $customer->fill([
            'first_name' => $from['first_name'] ?? $chat['first_name'] ?? $customer->first_name,
            'last_name' => $from['last_name'] ?? $chat['last_name'] ?? $customer->last_name,
            'username' => $from['username'] ?? $chat['username'] ?? $customer->username,
            'blocked_at' => null,
        ]);
        $customer->mode ??= 'bot';
        $customer->save();

        $this->bot->forceFill(['last_update_at' => now(), 'last_from_name' => $customer->name])->save();

        return $customer;
    }

    private function logIncoming(TelegramCustomer $customer, string $type, string $text, array $message): TelegramMessage
    {
        $path = null;
        if ($type === 'photo') {
            try {
                $largest = collect($message['photo'])->sortByDesc(fn ($p) => $p['file_size'] ?? (($p['width'] ?? 0) * ($p['height'] ?? 0)))->first();
                $path = 'telegram/' . $this->bot->tenant_id . '/' . Str::uuid() . '.jpg';
                Storage::disk('local')->put($path, $this->api->download($largest['file_id']));
            } catch (\Throwable $e) {
                Log::warning('Telegram photo download failed', ['tenant' => $this->bot->tenant_id]);
                $path = null;
            }
        }

        $incoming = TelegramMessage::create([
            'telegram_customer_id' => $customer->id,
            'direction' => 'in',
            'sender' => 'customer',
            'type' => $type,
            'text' => $type === 'other' && $text === '' ? '[' . $this->otherKind($message) . ']' : ($text ?: null),
            'photo_path' => $path,
            'telegram_message_id' => $message['message_id'] ?? null,
            'meta' => isset($message['button']) ? ['button' => $message['button']] : null,
        ]);

        $customer->forceFill([
            'unread_count' => $customer->unread_count + 1,
            'last_message_at' => now(),
            'last_message_preview' => Str::limit($type === 'photo' ? '📷 ' . $text : ($text ?: '…'), 80),
        ])->save();

        return $incoming;
    }

    private function otherKind(array $message): string
    {
        foreach (['sticker', 'voice', 'video', 'document', 'audio', 'location', 'contact', 'animation', 'video_note'] as $kind) {
            if (isset($message[$kind])) {
                return $kind;
            }
        }

        return 'message';
    }

    private function buttonLabel(array $query): string
    {
        $data = (string) ($query['data'] ?? '');
        foreach ($query['message']['reply_markup']['inline_keyboard'] ?? [] as $row) {
            foreach ($row as $button) {
                if (($button['callback_data'] ?? null) === $data) {
                    return '👆 ' . $button['text'];
                }
            }
        }

        return '👆 ' . $data;
    }

    private function tooMany(TelegramCustomer $customer): bool
    {
        $key = 'telegram:' . $this->bot->tenant_id . ':' . $customer->chat_id;
        if (RateLimiter::tooManyAttempts($key, self::PER_MINUTE)) {
            return true;
        }
        RateLimiter::hit($key, 60);

        return false;
    }

    /** Send a bot reply and keep it in the conversation. */
    private function send(TelegramCustomer $customer, string $text, ?array $buttons = null, array $meta = []): void
    {
        try {
            $sent = $this->api->sendMessage($customer->chat_id, $text, $buttons);
        } catch (TelegramError $e) {
            $this->failed($customer, $e);
            return;
        }
        $this->logOutgoing($customer, $text, $sent['message_id'] ?? null, $meta + ($buttons ? ['buttons' => $this->buttonTexts($buttons)] : []));
    }

    /** Send without logging (the "searching…" message, replaced by the answer). */
    private function sendRaw(TelegramCustomer $customer, string $text): ?int
    {
        try {
            return $this->api->sendMessage($customer->chat_id, $text)['message_id'] ?? null;
        } catch (TelegramError $e) {
            $this->failed($customer, $e);
            return null;
        }
    }

    /** Put the answer in place of "searching…" (or send it, if that message is gone). */
    private function finish(TelegramCustomer $customer, ?int $searchingId, string $text, ?array $buttons, array $meta): void
    {
        if ($customer->fresh()?->staffAnswers()) {
            return;
        }
        if ($searchingId) {
            try {
                $this->api->editMessageText($customer->chat_id, $searchingId, $text, $buttons);
                $this->logOutgoing($customer, $text, $searchingId, $meta + ($buttons ? ['buttons' => $this->buttonTexts($buttons)] : []));

                return;
            } catch (TelegramError) {
                // fall through: send it as a new message
            }
        }
        $this->send($customer, $text, $buttons, $meta);
    }

    private function logOutgoing(TelegramCustomer $customer, string $text, ?int $messageId, array $meta): void
    {
        TelegramMessage::create([
            'telegram_customer_id' => $customer->id,
            'direction' => 'out',
            'sender' => 'bot',
            'type' => 'text',
            'text' => $text,
            'telegram_message_id' => $messageId,
            'meta' => $meta ?: null,
        ]);
    }

    private function buttonTexts(array $buttons): array
    {
        return collect($buttons)->flatten(1)->pluck('text')->all();
    }

    private function failed(TelegramCustomer $customer, TelegramError $e): void
    {
        if ($e->isBlocked()) {
            $customer->forceFill(['blocked_at' => now()])->save();
        }
        Log::warning('Telegram send failed', ['tenant' => $this->bot->tenant_id, 'chat' => $customer->chat_id, 'error' => $e->getMessage()]);
    }
}
