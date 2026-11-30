<?php

use App\Livewire\AiSettings;
use App\Livewire\TelegramBotSettings;
use App\Models\Item;
use App\Models\ItemUnit;
use App\Models\PlatformAiSetting;
use App\Models\TelegramBot;
use App\Models\TelegramCustomer;
use App\Models\TelegramMessage;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\User;
use App\Support\Features;
use App\Support\Telegram\ShopBot;
use App\Support\Tenancy;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

beforeEach(function () {
    $this->withoutVite();
    Cache::flush();
    Features::flush();
    Http::preventStrayRequests();
    $this->tenant = Tenant::factory()->create(['telegram_enabled' => true, 'ai_enabled' => true]);
    $this->user = User::factory()->create(['tenant_id' => $this->tenant->id]);
    $this->boss = User::factory()->create(['tenant_id' => null, 'is_super_admin' => true]);
    $this->ai = PlatformAiSetting::current();
    $this->ai->update(['enabled' => true, 'groq_api_key' => 'gsk_example_private_123456789', 'gemini_api_key' => 'gemini_example_private_123456789']);

    Tenancy::runAs($this->tenant->id, function () {
        $retail = Unit::create(['name' => 'လက်လီ']);
        $this->item = Item::create(['name' => 'Polo Shirt', 'code' => 'POLO-001', 'input_date' => now(), 'quantity' => 4,
            'each_price' => 7654, 'total_cost_price' => 30616, 'left_stock' => 4]);
        ItemUnit::create(['item_id' => $this->item->id, 'unit_id' => $retail->id, 'price' => 13000]);
        $this->bot = TelegramBot::create(['token' => '123456:EXAMPLE_not_a_real_token_123456789',
            'webhook_secret' => 'test-secret', 'connected_at' => now(), 'ai_enabled' => true, 'contact_phone' => '09-123456789']);
    });
});

function smartwearAiResponse(string $intent = 'availability', array $items = ['Polo Shirt'], array $extra = []): array
{
    return ['choices' => [['message' => ['content' => json_encode(['intent' => $intent, 'items' => $items] + $extra)]]]];
}

function smartwearFakeAi($groq = null, $gemini = null): void
{
    Http::fake([
        'api.groq.com/*' => $groq ?? Http::response(smartwearAiResponse()),
        'generativelanguage.googleapis.com/*' => $gemini ?? Http::response(smartwearAiResponse()),
        'api.telegram.org/*' => Http::response(['ok' => true, 'result' => ['message_id' => 123]]),
    ]);
}

function smartwearAskAi(string $text = 'ပိုလိုရှပ်လေး လိုချင်တာ ရနိုင်သေးမလား', int $chat = 101): void
{
    Tenancy::runAs(test()->tenant->id, fn () => (new ShopBot(test()->bot->fresh()))->handle([
        'update_id' => random_int(1, 999999),
        'message' => ['message_id' => 1, 'chat' => ['id' => $chat, 'type' => 'private', 'first_name' => 'Customer'],
            'from' => ['id' => $chat, 'first_name' => 'Customer'], 'text' => $text],
    ]));
}

function smartwearAiCalls()
{
    return collect(Http::recorded())->filter(fn ($pair) => ! str_contains($pair[0]->url(), 'api.telegram.org'));
}

function smartwearAiAnswer(): string
{
    return (string) TelegramMessage::withoutGlobalScopes()->where('direction', 'out')->latest('id')->value('text');
}

test('only the super admin can open AI settings and see its menu link', function () {
    $this->get(route('ai-settings'))->assertRedirect(route('login'));
    $this->actingAs($this->user)->get(route('ai-settings'))->assertForbidden();
    $this->get(route('telegram.bot'))->assertOk()->assertDontSee('href="'.route('ai-settings').'"', false);
    $this->actingAs($this->boss)->get(route('ai-settings'))->assertOk()->assertSee('AI Settings');
    Livewire::actingAs($this->user)->test(AiSettings::class)->assertForbidden();
});

test('AI settings save encrypted keys without putting saved secrets in page snapshots', function () {
    Livewire::actingAs($this->boss)->test(AiSettings::class)
        ->assertSet('groq_api_key', '')->assertSet('gemini_api_key', '')
        ->assertDontSee('gsk_example_private_123456789')->assertDontSee('gemini_example_private_123456789')
        ->set('groq_api_key', 'gsk_replacement_private_987654321')
        ->call('save')->assertHasNoErrors()->assertSet('groq_api_key', '');
    $settings = $this->ai->fresh();
    expect($settings->groq_api_key)->toBe('gsk_replacement_private_987654321')
        ->and(DB::table('platform_ai_settings')->value('groq_api_key'))->not->toContain('gsk_replacement')
        ->and($settings->toArray())->not->toHaveKeys(['groq_api_key', 'gemini_api_key']);
    $this->actingAs($this->boss)->get(route('ai-settings'))->assertDontSee('gsk_replacement_private_987654321');
});

test('blank fields keep existing keys while models can be changed', function () {
    Livewire::actingAs($this->boss)->test(AiSettings::class)
        ->set('gemini_model', 'gemini-3.8-flash')->call('save')->assertHasNoErrors();
    expect($this->ai->fresh()->groq_api_key)->toBe('gsk_example_private_123456789')
        ->and($this->ai->fresh()->gemini_model)->toBe('gemini-3.8-flash');
});

test('enabling AI requires a key and removing the last key disables AI', function () {
    $page = Livewire::actingAs($this->boss)->test(AiSettings::class);
    $page->call('removeKey', 'groq')->call('removeKey', 'gemini')->assertSet('enabled', false);
    expect($this->ai->fresh()->enabled)->toBeFalse();
    $page->set('enabled', true)->call('save')->assertHasErrors(['enabled']);
    Http::assertNothingSent();
});

test('settings reject malformed keys and model IDs', function () {
    Livewire::actingAs($this->boss)->test(AiSettings::class)
        ->set('groq_api_key', 'key with spaces 123456')
        ->set('groq_model', 'https://example.com/?key=abc')
        ->call('save')->assertHasErrors(['groq_api_key', 'groq_model']);
});

test('shop users cannot call super admin save remove or connection actions', function () {
    $this->actingAs($this->user);
    foreach (['save', 'removeKey', 'testConnection'] as $action) {
        $component = new AiSettings;
        expect(fn () => $action === 'save' ? $component->save() : $component->{$action}('groq'))
            ->toThrow(\Illuminate\Auth\Access\AuthorizationException::class);
    }
    expect($this->ai->fresh()->groq_api_key)->toBe('gsk_example_private_123456789');
    Http::assertNothingSent();
});

test('the platform settings singleton is recreated with the same primary key', function () {
    $this->ai->delete();
    expect(PlatformAiSetting::current()->id)->toBe(1)
        ->and(PlatformAiSetting::current()->id)->toBe(1)
        ->and(PlatformAiSetting::count())->toBe(1);
});

test('connection tests use the saved key and verify structured responses', function () {
    smartwearFakeAi(Http::response(smartwearAiResponse('greeting', [])));
    Livewire::actingAs($this->boss)->test(AiSettings::class)->call('testConnection', 'groq')
        ->assertHasNoErrors()->assertDispatched('swal:message');
    Http::assertSent(fn (Request $r) => str_contains($r->url(), 'api.groq.com')
        && $r->hasHeader('Authorization', 'Bearer gsk_example_private_123456789')
        && $r['response_format']['json_schema']['strict'] === true);
});

test('Gemini connection tests use its endpoint and token parameter', function () {
    smartwearFakeAi(gemini: Http::response(smartwearAiResponse('greeting', [])));
    Livewire::actingAs($this->boss)->test(AiSettings::class)->call('testConnection', 'gemini')->assertHasNoErrors();
    Http::assertSent(fn (Request $r) => str_contains($r->url(), 'generativelanguage.googleapis.com')
        && $r->hasHeader('Authorization', 'Bearer gemini_example_private_123456789') && $r['max_tokens'] === 1024);
});

test('provider errors are explained without exposing provider bodies or keys', function (int $status) {
    smartwearFakeAi(Http::response(['error' => 'gsk_example_private_123456789 provider debug'], $status));
    Livewire::actingAs($this->boss)->test(AiSettings::class)->call('testConnection', 'groq')
        ->assertHasErrors(['connection'])->assertDontSee('provider debug')->assertDontSee('gsk_example_private_123456789');
})->with([401, 403, 429, 500]);

test('connection tests are rate limited and missing keys do not send requests', function () {
    $this->ai->update(['groq_api_key' => null]);
    $page = Livewire::actingAs($this->boss)->test(AiSettings::class);
    for ($i = 0; $i < 6; $i++) {
        $page->call('testConnection', 'groq');
    }
    $page->assertHasErrors(['connection'])->assertSee('Please wait a minute');
    Http::assertNothingSent();
});

test('shop settings cannot enable AI without the platform permission', function () {
    $this->tenant->update(['ai_enabled' => false]);
    Features::flush();
    Livewire::actingAs($this->user)->test(TelegramBotSettings::class)->set('ai_enabled', true)
        ->call('saveSettings')->assertHasErrors(['ai_enabled']);
});

test('shops can turn their own AI off while retaining platform permission', function () {
    Livewire::actingAs($this->user)->test(TelegramBotSettings::class)->set('ai_enabled', false)
        ->call('saveSettings')->assertHasNoErrors();
    expect($this->bot->fresh()->ai_enabled)->toBeFalse();
});

test('direct item matches and ordinary greetings use no AI requests', function () {
    smartwearFakeAi();
    smartwearAskAi('Polo Shirt ရှိလား');
    expect(smartwearAiAnswer())->toContain('13,000');
    smartwearAskAi('hello', 102);
    expect(smartwearAiCalls())->toHaveCount(0);
});

test('saved item aliases answer Telegram questions without using AI', function () {
    Tenancy::runAs($this->tenant->id, fn () => $this->item->replaceAliases(['ပိုလို', 'polo tee']));
    smartwearFakeAi();
    smartwearAskAi('ပိုလိုရှိလား');
    expect(smartwearAiAnswer())->toContain('Polo Shirt', '13,000');
    expect(smartwearAiCalls())->toHaveCount(0);
});

test('AI extracts names while all product details come from this shop database', function () {
    smartwearFakeAi();
    smartwearAskAi();
    expect(smartwearAiAnswer())->toContain('Polo Shirt', '13,000', 'ရှိပါတယ်')->not->toContain('7,654');
    $reply = TelegramMessage::withoutGlobalScopes()->where('direction', 'out')->latest('id')->first();
    expect($reply->meta['resolved_by'])->toBe('ai')->and($reply->meta['ai_provider'])->toBe('groq');
    $request = smartwearAiCalls()->first()[0];
    expect(json_encode($request->data()))->not->toContain('7654', '30616', '13000', 'gsk_example_private');
});

test('Telegram webhook runs AI inside the correct tenant after acknowledging the update', function () {
    smartwearFakeAi();
    $this->postJson(route('telegram.webhook', ['bot' => $this->bot->id, 'secret' => 'test-secret']), [
        'update_id' => 12345,
        'message' => ['message_id' => 1, 'chat' => ['id' => 105, 'type' => 'private', 'first_name' => 'Customer'],
            'from' => ['id' => 105], 'text' => 'ပိုလိုရှပ်လေး လိုချင်တာ ရနိုင်သေးမလား'],
    ], ['X-Telegram-Bot-Api-Secret-Token' => 'test-secret'])->assertOk()->assertJson(['ok' => true]);
    expect(smartwearAiCalls())->toHaveCount(1)->and(smartwearAiAnswer())->toContain('13,000');
});

test('AI resolves several products through selection buttons', function () {
    Tenancy::runAs($this->tenant->id, fn () => Item::create(['name' => 'Scarf', 'code' => 'SC-001', 'input_date' => now(),
        'quantity' => 1, 'each_price' => 1, 'total_cost_price' => 1, 'left_stock' => 1]));
    smartwearFakeAi(Http::response(smartwearAiResponse('price', ['Polo Shirt', 'Scarf'])));
    smartwearAskAi();
    $reply = TelegramMessage::withoutGlobalScopes()->where('direction', 'out')->latest('id')->first();
    expect($reply->meta['reply'])->toBe('choose')->and($reply->meta['item_ids'])->toHaveCount(2);
});

test('Groq failures fall back to Gemini', function (int $status) {
    smartwearFakeAi(Http::response(['error' => 'unavailable'], $status));
    smartwearAskAi();
    expect(smartwearAiCalls())->toHaveCount(2)->and(smartwearAiAnswer())->toContain('13,000');
    expect(TelegramMessage::withoutGlobalScopes()->where('direction', 'out')->latest('id')->first()->meta['ai_provider'])->toBe('gemini');
})->with([401, 404, 429, 500]);

test('connection failures fall back without leaking exception details', function () {
    smartwearFakeAi(Http::failedConnection('private provider response'));
    smartwearAskAi();
    expect(smartwearAiAnswer())->toContain('13,000')->not->toContain('private provider');
    Http::assertSent(fn (Request $r) => str_contains($r->url(), 'generativelanguage.googleapis.com'));
});

test('all provider failures keep the normal not-found reply', function () {
    smartwearFakeAi(Http::response(['error' => 'private-raw-error'], 429), Http::response(['error' => 'private-raw-error'], 500));
    smartwearAskAi();
    expect(smartwearAiAnswer())->toContain('မတွေ့ပါ')->not->toContain('private-raw-error');
});

test('unconfigured providers are skipped', function () {
    $this->ai->update(['groq_api_key' => null]);
    smartwearFakeAi();
    smartwearAskAi();
    expect(smartwearAiCalls())->toHaveCount(1)->and(smartwearAiAnswer())->toContain('13,000');
    Http::assertNotSent(fn (Request $r) => str_contains($r->url(), 'api.groq.com'));
});

test('non JSON provider output falls back without sending generated prose to the customer', function () {
    smartwearFakeAi(Http::response(['choices' => [['message' => ['content' => 'HALLUCINATED 999999 MMK']]]]));
    smartwearAskAi();
    expect(smartwearAiCalls())->toHaveCount(2)->and(smartwearAiAnswer())->toContain('13,000')->not->toContain('HALLUCINATED');
});

test('invalid AI results fall back and never become customer answers', function (array $payload) {
    smartwearFakeAi(Http::response(['choices' => [['message' => ['content' => json_encode($payload)]]]]));
    smartwearAskAi();
    expect(smartwearAiCalls())->toHaveCount(2)->and(smartwearAiAnswer())->toContain('13,000')->not->toContain('HALLUCINATED');
})->with([
    'invented price' => [['intent' => 'price', 'items' => ['Polo Shirt'], 'price' => 'HALLUCINATED']],
    'unknown intent' => [['intent' => 'HALLUCINATED', 'items' => ['Polo Shirt']]],
    'items not a list' => [['intent' => 'price', 'items' => ['name' => 'Polo Shirt']]],
    'empty query' => [['intent' => 'price', 'items' => []]],
]);

test('AI can return fixed contact and greeting templates', function (string $intent) {
    smartwearFakeAi(Http::response(smartwearAiResponse($intent, [])));
    smartwearAskAi('Could you help me with a quick question?');
    expect(smartwearAiAnswer())->toContain($intent === 'contact' ? '09-123456789' : 'ကြိုဆိုပါတယ်');
})->with(['contact', 'greeting']);

test('AI never resolves items belonging to another shop', function () {
    $other = Tenant::factory()->create();
    Tenancy::runAs($other->id, fn () => Item::create(['name' => 'SECRET-OTHER-SHOP', 'code' => 'SECRET-9', 'input_date' => now(),
        'quantity' => 1, 'each_price' => 99, 'total_cost_price' => 99, 'left_stock' => 1]));
    smartwearFakeAi(Http::response(smartwearAiResponse('price', ['SECRET-OTHER-SHOP'])));
    smartwearAskAi();
    expect(smartwearAiAnswer())->toContain('မတွေ့ပါ')->not->toContain('SECRET-OTHER-SHOP');
});

test('each AI permission layer prevents requests when disabled', function (string $layer) {
    match ($layer) {
        'platform' => $this->ai->update(['enabled' => false]),
        'tenant' => $this->tenant->update(['ai_enabled' => false]),
        'telegram' => $this->tenant->update(['telegram_enabled' => false]),
        'shop' => $this->bot->update(['ai_enabled' => false]),
    };
    Features::flush();
    smartwearFakeAi();
    smartwearAskAi();
    expect(smartwearAiCalls())->toHaveCount(0);
})->with(['platform', 'tenant', 'telegram', 'shop']);

test('staff takeover prevents AI requests and automated replies', function () {
    Tenancy::runAs($this->tenant->id, fn () => TelegramCustomer::create(['chat_id' => 101, 'mode' => 'staff']));
    smartwearFakeAi();
    smartwearAskAi();
    Http::assertNothingSent();
    expect(TelegramMessage::withoutGlobalScopes()->where('direction', 'out')->count())->toBe(0);
});

test('staff taking over during an AI request stops its automatic reply', function () {
    Http::fake(function (Request $r) {
        if (str_contains($r->url(), 'api.groq.com')) {
            TelegramCustomer::query()->where('chat_id', 101)->update(['mode' => 'staff']);

            return Http::response(smartwearAiResponse());
        }

        return Http::response(['ok' => true, 'result' => ['message_id' => 123]]);
    });
    smartwearAskAi();
    expect(TelegramMessage::withoutGlobalScopes()->where('direction', 'out')->count())->toBe(0);
    Http::assertNotSent(fn (Request $r) => str_ends_with($r->url(), '/editMessageText'));
});

test('revoking shop AI permission during a request discards its result', function () {
    Http::fake(function (Request $r) {
        if (str_contains($r->url(), 'api.groq.com')) {
            test()->tenant->update(['ai_enabled' => false]);

            return Http::response(smartwearAiResponse());
        }

        return Http::response(['ok' => true, 'result' => ['message_id' => 123]]);
    });
    smartwearAskAi();
    expect(smartwearAiAnswer())->toContain('မတွေ့ပါ')->not->toContain('13,000');
});

test('the tenant AI budget is shared across customers', function () {
    smartwearFakeAi();
    \Illuminate\Support\Facades\RateLimiter::increment('telegram-ai:'.$this->tenant->id, decaySeconds: 60, amount: 30);
    smartwearAskAi();
    expect(smartwearAiCalls())->toHaveCount(0);
});

test('oversize input does not call AI', function () {
    smartwearFakeAi();
    smartwearAskAi(str_repeat('မေးခွန်း ', 200));
    expect(smartwearAiCalls())->toHaveCount(0);
});
