<?php

use App\Livewire\TelegramBotSettings;
use App\Livewire\TelegramChats;
use App\Livewire\Tenants;
use App\Models\Item;
use App\Models\ItemVariant;
use App\Models\Role;
use App\Models\Setting;
use App\Models\TelegramBot;
use App\Models\TelegramCustomer;
use App\Models\TelegramMessage;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\User;
use App\Support\Features;
use App\Support\Menu;
use App\Support\Tenancy;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function () {
    $this->withoutVite();
    Storage::fake('local');
    Role::firstOrCreate(['name' => 'admin']);
    $this->tenant = Tenant::factory()->create(['telegram_enabled' => true]);
    $this->user = User::factory()->create(['tenant_id' => $this->tenant->id]);
    Features::flush();

    Tenancy::runAs($this->tenant->id, function () {
        Setting::firstOrCreate([])->update(['shop_name_title_one' => 'SmartWear', 'phone_number' => '09-111222333']);
        $this->retail = Unit::create(['name' => 'လက်လီ']);
        $this->wholesale = Unit::create(['name' => 'လက်ကား']);

        $this->polo = Item::create(['name' => 'Polo Shirt', 'code' => 'SH-004', 'input_date' => now(), 'quantity' => 0, 'each_price' => 7000, 'total_cost_price' => 0, 'left_stock' => 0]);
        $this->polo->forceFill(['has_variants' => true])->save();
        \App\Models\ItemUnit::create(['item_id' => $this->polo->id, 'unit_id' => $this->retail->id, 'price' => 13000]);
        \App\Models\ItemUnit::create(['item_id' => $this->polo->id, 'unit_id' => $this->wholesale->id, 'price' => 11000]);
        foreach (['S' => 3, 'M' => 5, 'XL' => 0] as $size => $stock) {
            ItemVariant::create(['item_id' => $this->polo->id, 'size' => $size, 'left_stock' => $stock]);
        }
        \App\Support\Stock::syncItem($this->polo->fresh());

        $this->scarf = Item::create(['name' => 'ပိုးပဝါ', 'code' => 'AC-001', 'input_date' => now(), 'quantity' => 4, 'each_price' => 6000, 'total_cost_price' => 0, 'left_stock' => 4]);
        \App\Models\ItemUnit::create(['item_id' => $this->scarf->id, 'unit_id' => $this->retail->id, 'price' => 11000]);
        $this->shirt = Item::create(['name' => 'ရှပ်အင်္ကျီ အဖြူ', 'code' => 'SH-001', 'input_date' => now(), 'quantity' => 0, 'each_price' => 9000, 'total_cost_price' => 0, 'left_stock' => 0]);
        \App\Models\ItemUnit::create(['item_id' => $this->shirt->id, 'unit_id' => $this->retail->id, 'price' => 16000]);
        $this->shirt2 = Item::create(['name' => 'ရှပ်အင်္ကျီ အကွက်', 'code' => 'SH-002', 'input_date' => now(), 'quantity' => 2, 'each_price' => 8000, 'total_cost_price' => 0, 'left_stock' => 2]);
        \App\Models\ItemUnit::create(['item_id' => $this->shirt2->id, 'unit_id' => $this->retail->id, 'price' => 14000]);

        $this->bot = TelegramBot::create(['token' => '123456:ABCDEFGHIJKLMNOPQRSTUVWXYZabcdef123', 'webhook_secret' => 'secret123', 'connected_at' => now(), 'username' => 'smartwear_bot']);
    });

    fakeTelegram();
});

function fakeTelegram(): void
{
    $GLOBALS['telegram_fails'] = null;
    Http::fake(function (Request $request) {
        if ($GLOBALS['telegram_fails'] ?? null) {
            return Http::response(['ok' => false, 'error_code' => 401, 'description' => 'Unauthorized'], 401);
        }
        if (str_contains($request->url(), '/file/bot')) {
            return Http::response('JPEG-BYTES', 200);
        }
        $method = preg_replace('#.*/bot[^/]+/#', '', $request->url());

        return Http::response(['ok' => true, 'result' => match ($method) {
            'getMe' => ['id' => 99, 'username' => 'smartwear_bot', 'first_name' => 'SmartWear Shop'],
            'sendMessage', 'sendPhoto' => ['message_id' => random_int(100, 99999)],
            'getFile' => ['file_path' => 'photos/file_1.jpg'],
            default => true,
        }]);
    });
}

/** Calls made to Telegram, by method: [request data, ...] */
function telegramCalls(string $method): array
{
    return collect(Http::recorded())
        ->filter(fn ($pair) => str_ends_with($pair[0]->url(), '/' . $method))
        ->map(fn ($pair) => $pair[0]->data())
        ->values()->all();
}

function webhook(array $update, string $secret = 'secret123', ?string $header = null)
{
    return test()->postJson(route('telegram.webhook', ['bot' => test()->bot->id, 'secret' => $secret]), $update,
        ['X-Telegram-Bot-Api-Secret-Token' => $header ?? $secret]);
}

function textFrom(string $text, int $chat = 555): array
{
    return ['update_id' => random_int(1, 1e9), 'message' => [
        'message_id' => random_int(1, 1e6), 'chat' => ['id' => $chat, 'type' => 'private', 'first_name' => 'Ma Hla'],
        'from' => ['id' => $chat, 'first_name' => 'Ma Hla', 'username' => 'mahla'], 'text' => $text,
    ]];
}

/** The text of the newest message the bot sent or edited. */
function lastAnswer(): string
{
    $last = collect(Http::recorded())
        ->filter(fn ($pair) => preg_match('#/(sendMessage|editMessageText)$#', $pair[0]->url()))
        ->last();

    return (string) ($last[0]->data()['text'] ?? '');
}

// ------------------------------------------------------------ switches

test('Telegram pages are closed and hidden while the super admin has not switched Telegram on', function () {
    $this->tenant->update(['telegram_enabled' => false]);
    Features::flush();
    $this->actingAs($this->user);

    $this->get(route('telegram.chats'))->assertForbidden();
    $this->get(route('telegram.bot'))->assertForbidden();
    expect(collect(Menu::visibleItems())->pluck('route'))->not->toContain('telegram.chats');

    $this->tenant->update(['telegram_enabled' => true]);
    Features::flush();
    $this->get(route('telegram.chats'))->assertOk();
    $this->get(route('telegram.bot'))->assertOk();
    expect(collect(Menu::visibleItems())->pluck('route'))->toContain('telegram.chats', 'telegram.bot');
});

test('the super admin switches Telegram and AI per shop; AI needs Telegram', function () {
    $boss = User::factory()->create(['tenant_id' => null, 'is_super_admin' => true]);
    $this->actingAs($boss);
    $shop = Tenant::factory()->create();

    Livewire::test(Tenants::class)->call('toggleFeature', $shop->id, 'ai');
    expect($shop->fresh()->ai_enabled)->toBeTrue()->and($shop->fresh()->telegram_enabled)->toBeTrue();

    Livewire::test(Tenants::class)->call('toggleFeature', $shop->id, 'telegram');
    expect($shop->fresh()->ai_enabled)->toBeFalse()->and($shop->fresh()->telegram_enabled)->toBeFalse();
});

test('new shops have Telegram and AI off', function () {
    $shop = Tenant::factory()->create();
    expect($shop->fresh()->telegram_enabled)->toBeFalse()->and($shop->fresh()->ai_enabled)->toBeFalse();
});

// ------------------------------------------------------------ connecting

test('connecting a bot checks the token and points the webhook at the shop with a secret', function () {
    $this->actingAs($this->user);
    $this->bot->update(['connected_at' => null, 'token' => null]);

    Livewire::test(TelegramBotSettings::class)
        ->set('token', '987654321:AAFkTESTtokenTESTtokenTESTtoken123')->call('connect')->assertHasNoErrors();

    $bot = $this->bot->fresh();
    $hook = telegramCalls('setWebhook')[0];
    expect($bot->isConnected())->toBeTrue()
        ->and($bot->username)->toBe('smartwear_bot')
        ->and($bot->token)->toBe('987654321:AAFkTESTtokenTESTtokenTESTtoken123')
        ->and($hook['url'])->toBe(route('telegram.webhook', ['bot' => $bot->id, 'secret' => $bot->webhook_secret]))
        ->and($hook['secret_token'])->toBe($bot->webhook_secret);
    // the token is stored encrypted
    expect(\Illuminate\Support\Facades\DB::table('telegram_bots')->value('token'))->not->toContain('987654321');
});

test('a wrong token is explained, not saved', function () {
    $this->actingAs($this->user);
    Livewire::test(TelegramBotSettings::class)->set('token', 'hello')->call('connect')->assertHasErrors(['token']);

    $GLOBALS['telegram_fails'] = 401;
    Livewire::test(TelegramBotSettings::class)->set('token', '987654321:AAFkTESTtokenTESTtokenTESTtoken123')->call('connect')->assertHasErrors(['token'])
        ->assertSee('not valid');
    expect($this->bot->fresh()->token)->toBe('123456:ABCDEFGHIJKLMNOPQRSTUVWXYZabcdef123');
});

test('the test box turns green once any message arrives', function () {
    $this->actingAs($this->user);
    Livewire::test(TelegramBotSettings::class)->assertSee('send it any message');
    webhook(textFrom('hi'));
    Livewire::test(TelegramBotSettings::class)->assertSee('Ma Hla');
});

// ------------------------------------------------------------ webhook safety

test('the webhook needs the bot secret in the URL and the header', function () {
    webhook(textFrom('hi'), 'wrong')->assertNotFound();
    webhook(textFrom('hi'), 'secret123', 'wrong')->assertNotFound();
    expect(Http::recorded())->toHaveCount(0);
});

test('a shop with Telegram switched off gets no answers', function () {
    $this->tenant->update(['telegram_enabled' => false]);
    webhook(textFrom('polo'))->assertOk();
    expect(telegramCalls('sendMessage'))->toBe([])
        ->and(TelegramMessage::withoutGlobalScopes()->count())->toBe(0);
});

// ------------------------------------------------------------ answers

test('/start gets the welcome with the contact button', function () {
    webhook(textFrom('/start'))->assertOk();
    $send = telegramCalls('sendMessage')[0];
    expect($send['text'])->toContain('SmartWear')->toContain('ကြိုဆိုပါတယ်')
        ->and($send['reply_markup']['inline_keyboard'][0][0]['callback_data'])->toBe('c');
});

test('an item with sizes: "searching…" first, then retail price and in / out of stock per size', function () {
    webhook(textFrom('polo ရှိလား'));

    expect(telegramCalls('sendMessage')[0]['text'])->toContain('ရှာနေပါတယ်');
    $answer = lastAnswer();
    expect($answer)->toContain('Polo Shirt')->toContain('13,000 ကျပ်')     // retail, not wholesale
        ->toContain("S  ✅")->toContain("M  ✅")->toContain('XL  ❌')
        ->not->toContain('7,000')                                          // never the cost price
        ->not->toContain('(5)');                                           // quantity hidden by default
});

test('the shop can show quantities and another price level', function () {
    Tenancy::runAs($this->tenant->id, fn () => $this->bot->update(['show_quantity' => true, 'price_level' => 'wholesale']));
    webhook(textFrom('Polo Shirt'));
    expect(lastAnswer())->toContain('11,000 ကျပ်')->toContain('M  ✅ (5)');
});

test('an item without sizes, in stock and sold out', function () {
    webhook(textFrom('ပိုးပဝါ ဈေးဘယ်လောက်လဲ'));
    expect(lastAnswer())->toContain('ပိုးပဝါ')->toContain('11,000 ကျပ်')->toContain('✅ ရှိပါတယ်');
});

test('several matches give buttons; pressing one answers for that item', function () {
    webhook(textFrom('ရှပ်အင်္ကျီ'));
    $edit = collect(telegramCalls('editMessageText'))->last();
    $buttons = collect($edit['reply_markup']['inline_keyboard'])->flatten(1);
    expect($buttons->pluck('text')->all())->toContain('ရှပ်အင်္ကျီ အဖြူ', 'ရှပ်အင်္ကျီ အကွက်');

    webhook(['update_id' => 7, 'callback_query' => [
        'id' => 'cb1', 'from' => ['id' => 555, 'first_name' => 'Ma Hla'], 'data' => 'i:' . $this->shirt->id,
        'message' => ['message_id' => 1, 'chat' => ['id' => 555, 'type' => 'private'], 'reply_markup' => $edit['reply_markup']],
    ]]);
    expect(lastAnswer())->toContain('ရှပ်အင်္ကျီ အဖြူ')->toContain('16,000')->toContain('ကုန်နေပါတယ်');
});

test('the contact button shows the shop phone', function () {
    webhook(['update_id' => 8, 'callback_query' => [
        'id' => 'cb2', 'from' => ['id' => 555, 'first_name' => 'Ma Hla'], 'data' => 'c',
        'message' => ['message_id' => 1, 'chat' => ['id' => 555, 'type' => 'private']],
    ]]);
    expect(lastAnswer())->toContain('09-111222333');
});

test('not found says so, with close names as buttons', function () {
    webhook(textFrom('jeans ရှိလား'));
    expect(lastAnswer())->toContain('“jeans”')->toContain('မတွေ့ပါ');
});

test('Zawgyi typing is understood', function () {
    webhook(textFrom(\Rabbit::uni2zg('ပိုးပဝါ ရှိလား')));
    expect(lastAnswer())->toContain('ပိုးပဝါ')->toContain('11,000');
});

test('a bot only finds its own shop\'s items', function () {
    $other = Tenant::factory()->create(['telegram_enabled' => true]);
    Tenancy::runAs($other->id, fn () => Item::create(['name' => 'Secret Jacket', 'code' => 'X-1', 'input_date' => now(), 'quantity' => 1, 'each_price' => 1, 'total_cost_price' => 1, 'left_stock' => 1]));

    webhook(textFrom('Secret Jacket'));
    expect(lastAnswer())->toContain('မတွေ့ပါ');
});

test('customer photos are kept for staff, and the bot asks for the name', function () {
    webhook(['update_id' => 9, 'message' => [
        'message_id' => 2, 'chat' => ['id' => 555, 'type' => 'private'], 'from' => ['id' => 555, 'first_name' => 'Ma Hla'],
        'photo' => [['file_id' => 'small', 'file_size' => 100], ['file_id' => 'big', 'file_size' => 9000]], 'caption' => 'ဒါရှိလား',
    ]]);

    $msg = TelegramMessage::withoutGlobalScopes()->where('type', 'photo')->first();
    expect($msg->text)->toBe('ဒါရှိလား')->and(Storage::disk('local')->get($msg->photo_path))->toBe('JPEG-BYTES')
        ->and(telegramCalls('getFile')[0]['file_id'])->toBe('big')
        ->and(lastAnswer())->toContain('ပုံရပါပြီ');
});

test('everything is kept for the chat page, both ways, and counts as unread', function () {
    webhook(textFrom('polo'));
    $customer = TelegramCustomer::withoutGlobalScopes()->first();
    $messages = TelegramMessage::withoutGlobalScopes()->orderBy('id')->get();

    expect($customer->name)->toBe('Ma Hla')->and($customer->unread_count)->toBe(1)
        ->and($messages->pluck('sender')->all())->toBe(['customer', 'bot'])
        ->and($messages[1]->text)->toContain('Polo Shirt');
});

test('while staff answer a customer the bot stays quiet', function () {
    Tenancy::runAs($this->tenant->id, fn () => TelegramCustomer::create(['chat_id' => 555, 'first_name' => 'Ma Hla', 'mode' => 'staff']));
    webhook(textFrom('polo'));
    expect(telegramCalls('sendMessage'))->toBe([])
        ->and(TelegramCustomer::withoutGlobalScopes()->first()->unread_count)->toBe(1);
});

test('too many messages in a minute are not all answered', function () {
    for ($i = 0; $i < 12; $i++) {
        webhook(textFrom('hi'));
    }
    expect(count(telegramCalls('sendMessage')))->toBe(\App\Support\Telegram\ShopBot::PER_MINUTE);
});

// ------------------------------------------------------------ chat page

test('staff take over a customer, write and send a photo, then hand back to the bot', function () {
    $this->actingAs($this->user);
    webhook(textFrom('polo'));
    Http::fake(); fakeTelegram();
    $customer = Tenancy::runAs($this->tenant->id, fn () => TelegramCustomer::first());

    $page = Livewire::test(TelegramChats::class)->call('select', $customer->id);
    expect($customer->fresh()->unread_count)->toBe(0);

    // the bot is answering: staff cannot write yet
    $page->set('reply', 'hello')->call('send')->assertHasErrors(['reply']);
    expect(telegramCalls('sendMessage'))->toBe([]);

    $page->call('toggleMode');
    expect($customer->fresh()->mode)->toBe('staff');
    $page->set('reply', 'XL မနက်ဖြန် ရောက်ပါမယ်')->call('send')->assertHasNoErrors();
    expect(telegramCalls('sendMessage')[0])->toMatchArray(['chat_id' => 555, 'text' => 'XL မနက်ဖြန် ရောက်ပါမယ်']);

    $page->set('photo', UploadedFile::fake()->image('xl.jpg'))->set('reply', 'ဒီအရောင်ပါ')->call('send')->assertHasNoErrors();
    expect(telegramCalls('sendPhoto'))->toHaveCount(1);

    $staffMsgs = Tenancy::runAs($this->tenant->id, fn () => TelegramMessage::where('sender', 'staff')->where('direction', 'out')->get());
    expect($staffMsgs)->toHaveCount(2)->and($staffMsgs[0]->user_id)->toBe($this->user->id)->and($staffMsgs[1]->photo_path)->not->toBeNull();

    $page->call('toggleMode');
    expect($customer->fresh()->mode)->toBe('bot');
});

test('conversation photos are only for the shop\'s staff', function () {
    webhook(['update_id' => 9, 'message' => [
        'message_id' => 2, 'chat' => ['id' => 555, 'type' => 'private'], 'from' => ['id' => 555, 'first_name' => 'Ma Hla'],
        'photo' => [['file_id' => 'big', 'file_size' => 9000]],
    ]]);
    $msg = TelegramMessage::withoutGlobalScopes()->where('type', 'photo')->first();

    $this->get(route('telegram.photo', $msg->id))->assertRedirect();     // guests
    $this->actingAs($this->user)->get(route('telegram.photo', $msg->id))->assertOk();

    $stranger = User::factory()->create(['tenant_id' => Tenant::factory()->create(['telegram_enabled' => true])->id]);
    Features::flush();
    $this->actingAs($stranger)->get(route('telegram.photo', $msg->id))->assertNotFound();
});

test('customer photos are deleted after 90 days, the messages stay', function () {
    webhook(['update_id' => 9, 'message' => [
        'message_id' => 2, 'chat' => ['id' => 555, 'type' => 'private'], 'from' => ['id' => 555, 'first_name' => 'Ma Hla'],
        'photo' => [['file_id' => 'big', 'file_size' => 9000]],
    ]]);
    $msg = TelegramMessage::withoutGlobalScopes()->where('type', 'photo')->first();
    $path = $msg->photo_path;
    $msg->forceFill(['created_at' => now()->subDays(91)])->saveQuietly();

    $this->artisan('telegram:prune-photos')->assertSuccessful();
    expect($msg->fresh()->photo_path)->toBeNull()->and(Storage::disk('local')->exists($path))->toBeFalse()
        ->and(TelegramMessage::withoutGlobalScopes()->whereKey($msg->id)->exists())->toBeTrue();
});
