<?php

use App\Jobs\IndexItemPhoto;
use App\Jobs\SearchTelegramPhoto;
use App\Livewire\AiSettings;
use App\Livewire\ItemPhotos;
use App\Models\Item;
use App\Models\ItemPhoto;
use App\Models\ItemUnit;
use App\Models\PlatformAiSetting;
use App\Models\Role;
use App\Models\TelegramBot;
use App\Models\TelegramCustomer;
use App\Models\TelegramMessage;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\User;
use App\Support\Features;
use App\Support\Permissions;
use App\Support\Telegram\ShopBot;
use App\Support\Tenancy;
use App\Support\Vision\ItemPhotoStore;
use App\Support\Vision\PhotoMatcher;
use App\Support\Vision\VisionClient;
use App\Support\Vision\VisionException;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function () {
    $this->withoutVite();
    Cache::flush();
    Features::flush();
    Permissions::flush();
    Http::preventStrayRequests();
    Queue::fake();
    Storage::fake('local');
    Storage::fake('public');
    Role::firstOrCreate(['name' => 'admin']);
    $this->tenant = Tenant::factory()->create(['telegram_enabled' => true, 'ai_enabled' => true]);
    $this->user = User::factory()->create(['tenant_id' => $this->tenant->id]);
    $this->boss = User::factory()->create(['tenant_id' => null, 'is_super_admin' => true]);
    $this->actingAs($this->user);
    $this->settings = PlatformAiSetting::current();
    $this->settings->update([
        'vision_enabled' => true,
        'vision_url' => 'https://visiontest.lambda-url.ap-southeast-1.on.aws/',
        'vision_token' => 'vision_private_test_token_123456789',
    ]);
    $this->item = Item::create(['name' => 'Cotton Shirt', 'code' => 'CT-001', 'input_date' => now(),
        'quantity' => 4, 'left_stock' => 4, 'each_price' => 7000, 'total_cost_price' => 28000]);
    $unit = Unit::create(['name' => 'လက်လီ']);
    ItemUnit::create(['item_id' => $this->item->id, 'unit_id' => $unit->id, 'price' => 13000]);
    $this->bot = TelegramBot::create(['token' => '123456:VISION_TEST_NOT_A_REAL_TELEGRAM_TOKEN',
        'webhook_secret' => 'vision-webhook-secret', 'connected_at' => now(), 'ai_enabled' => true]);
});

afterEach(function () {
    Permissions::flush();
    Features::flush();
});

function visionTestFile(int $color = 50): UploadedFile
{
    $img = imagecreatetruecolor(320, 400);
    imagefill($img, 0, 0, imagecolorallocate($img, $color, 80, 170));
    ob_start();
    imagepng($img);
    $bytes = ob_get_clean();
    imagedestroy($img);

    return UploadedFile::fake()->createWithContent('reference.png', $bytes);
}

function visionTestVector(float $score = 1): array
{
    return [$score, sqrt(max(0, 1 - $score * $score)), ...array_fill(0, 510, 0.0)];
}

function visionTestResponse(array $extra = []): array
{
    return array_replace([
        'model' => 'Qdrant/clip-ViT-B-32-vision', 'dim' => 512, 'vector' => visionTestVector(),
        'blurry' => false, 'too_dark' => false, 'sharpness' => 500.0, 'brightness' => 100.0,
        'width' => 320, 'height' => 400, 'ms' => 40,
    ], $extra);
}

function visionFakeHttp(?callable $duringVision = null, array $response = []): void
{
    Http::fake(function (Request $request) use ($duringVision, $response) {
        if (str_contains($request->url(), '.lambda-url.')) {
            if ($duringVision) {
                $duringVision();
            }
            return Http::response($request->method() === 'GET'
                ? ['ok' => true, 'model' => 'Qdrant/clip-ViT-B-32-vision'] : visionTestResponse($response));
        }
        if (str_contains($request->url(), '/file/bot')) {
            $file = visionTestFile();
            return Http::response(file_get_contents($file->getRealPath()));
        }
        if (str_ends_with($request->url(), '/getFile')) {
            return Http::response(['ok' => true, 'result' => ['file_path' => 'photos/test.png']]);
        }
        return Http::response(['ok' => true, 'result' => ['message_id' => random_int(100, 999999)]]);
    });
}

function visionCalls()
{
    return collect(Http::recorded())->filter(fn ($pair) => str_contains($pair[0]->url(), '.lambda-url.'));
}

function visionReference(?Item $item = null, float $score = 1, int $color = 50): ItemPhoto
{
    $photo = app(ItemPhotoStore::class)->add($item ?? test()->item, visionTestFile($color));
    $photo->forceFill(['status' => 'ready', 'model' => test()->settings->vision_model,
        'vector' => visionTestVector($score), 'indexed_at' => now()])->save();

    return $photo;
}

function visionIncomingPhoto(int $id = 42): TelegramMessage
{
    (new ShopBot(test()->bot->fresh()))->handle([
        'update_id' => $id, 'message' => ['message_id' => $id,
            'chat' => ['id' => 777, 'type' => 'private', 'first_name' => 'Customer'],
            'photo' => [['file_id' => 'test-photo', 'width' => 320, 'height' => 400]],
        ],
    ]);

    return TelegramMessage::where('direction', 'in')->latest('id')->firstOrFail();
}

function visionRunPhoto(TelegramMessage $message): void
{
    (new SearchTelegramPhoto((int) test()->tenant->id, (int) test()->bot->id, (int) $message->id))
        ->handle(app(VisionClient::class), app(PhotoMatcher::class));
}

test('vision secrets are encrypted, hidden and preserved when the field is empty', function () {
    Livewire::actingAs($this->boss)->test(AiSettings::class)
        ->assertSet('vision_token', '')->assertDontSee('vision_private_test_token_123456789')
        ->set('vision_token', 'new_vision_private_test_987654321')->call('saveVision')
        ->assertHasNoErrors()->assertSet('vision_token', '');
    $settings = $this->settings->fresh();
    expect($settings->vision_token)->toBe('new_vision_private_test_987654321')
        ->and(DB::table('platform_ai_settings')->value('vision_token'))->not->toBe($settings->vision_token)
        ->and($settings->toArray())->not->toHaveKey('vision_token');
    Livewire::test(AiSettings::class)->call('saveVision')->assertHasNoErrors();
    expect($settings->fresh()->vision_token)->toBe('new_vision_private_test_987654321');
});

test('only super admins can save, test or remove Lambda settings', function () {
    Livewire::test(AiSettings::class)->assertForbidden();
    foreach (['saveVision', 'testVisionConnection', 'removeVisionToken'] as $method) {
        $page = Livewire::actingAs($this->boss)->test(AiSettings::class);
        $this->actingAs($this->user);
        $page->call($method)->assertForbidden();
    }
    Http::assertNothingSent();
});

test('the Lambda URL accepts only a plain HTTPS AWS function endpoint', function (string $url) {
    Livewire::actingAs($this->boss)->test(AiSettings::class)
        ->set('vision_url', $url)->call('saveVision')->assertHasErrors('vision_url');
    Http::assertNothingSent();
})->with([
    'http://localhost/', 'https://127.0.0.1/', 'https://example.com/', 'file:///etc/passwd',
    'https://visiontest.lambda-url.ap-southeast-1.on.aws.evil.example/',
    'https://visiontest.lambda-url.ap-southeast-1.on.aws/?token=secret',
    'https://user:pass@visiontest.lambda-url.ap-southeast-1.on.aws/',
    'https://visiontest.lambda-url.ap-southeast-1.on.aws/other',
]);

test('Lambda connection tests send the saved token and are rate limited', function () {
    visionFakeHttp();
    $page = Livewire::actingAs($this->boss)->test(AiSettings::class);
    for ($i = 0; $i < 5; $i++) {
        $page->call('testVisionConnection')->assertHasNoErrors()->assertDispatched('swal:message');
    }
    $page->call('testVisionConnection')->assertHasErrors('vision_connection');
    expect(visionCalls())->toHaveCount(5);
    Http::assertSent(fn (Request $r) => $r->hasHeader('X-Vision-Token', 'vision_private_test_token_123456789'));
});

test('removing the token disables only photo search', function () {
    $this->settings->update(['enabled' => true, 'groq_api_key' => 'gsk_test_keep_this_key_1234']);
    Livewire::actingAs($this->boss)->test(AiSettings::class)->call('removeVisionToken');
    expect($this->settings->fresh()->vision_enabled)->toBeFalse()
        ->and($this->settings->fresh()->vision_token)->toBeNull()
        ->and($this->settings->fresh()->enabled)->toBeTrue();
});

test('invalid vectors, quality values and model versions are refused', function (array $extra) {
    visionFakeHttp(null, $extra);
    $file = visionTestFile();
    expect(fn () => app(VisionClient::class)->embed(file_get_contents($file->getRealPath()), 'image/png', $this->settings))
        ->toThrow(VisionException::class);
})->with([
    'short vector' => [['vector' => [1, 0]]],
    'zero vector' => [['vector' => array_fill(0, 512, 0)]],
    'text vector' => [['vector' => array_fill(0, 512, 'private-provider-body')]],
    'wrong model' => [['model' => 'different-model']],
    'wrong dimension' => [['dim' => 768]],
    'invalid quality' => [['blurry' => 'false']],
]);

test('provider failures are sanitized and redirects are not followed', function () {
    Http::fake(['*' => Http::response('PRIVATE_PROVIDER_BODY_WITH_SECRET', 302, ['Location' => 'https://example.com/'])]);
    try {
        app(VisionClient::class)->health($this->settings);
        test()->fail('Expected a connection failure');
    } catch (VisionException $e) {
        expect($e->getMessage())->not->toContain('PRIVATE_PROVIDER_BODY_WITH_SECRET')
            ->not->toContain($this->settings->vision_token);
    }
    Http::assertSentCount(1);
});

test('photo uploads are private, queued on the vision connection and do not change stock', function () {
    Livewire::test(ItemPhotos::class, ['item' => $this->item])
        ->assertSee('Open camera')->assertSee('Capture and save')
        ->set('uploads', [visionTestFile(40), visionTestFile(100)])
        ->call('saveUploads')->assertHasNoErrors()->assertSet('uploads', []);
    expect(ItemPhoto::count())->toBe(2)->and($this->item->fresh()->left_stock)->toBe(4);
    foreach (ItemPhoto::all() as $photo) {
        Storage::disk('local')->assertExists($photo->path);
        Storage::disk('public')->assertMissing($photo->path);
        expect($photo->tenant_id)->toBe($this->tenant->id)->and($photo->status)->toBe('pending');
    }
    Queue::assertPushed(IndexItemPhoto::class, 2);
    Queue::assertPushed(IndexItemPhoto::class, fn ($job) => $job->tenantId === $this->tenant->id
        && $job->connection === 'vision' && $job->queue === 'vision'
        && ! str_contains(serialize($job), $this->settings->vision_token));
    Http::assertNothingSent();
});

test('a captured photo uses the same private upload and indexing flow', function () {
    Livewire::test(ItemPhotos::class, ['item' => $this->item])
        ->set('cameraPhoto', visionTestFile())->call('saveCaptured')
        ->assertHasNoErrors()->assertSet('cameraPhoto', null);
    expect(ItemPhoto::count())->toBe(1);
    Queue::assertPushed(IndexItemPhoto::class, 1);
});

test('duplicate reference images are stored and queued once', function () {
    $store = app(ItemPhotoStore::class);
    $first = $store->add($this->item, visionTestFile());
    $again = $store->add($this->item, visionTestFile());
    expect($again->id)->toBe($first->id)->and(ItemPhoto::count())->toBe(1);
    Queue::assertPushed(IndexItemPhoto::class, 1);
});

test('the existing item cover can be indexed without changing the cover', function () {
    $file = visionTestFile();
    Storage::disk('public')->put('items/existing.png', file_get_contents($file->getRealPath()));
    $this->item->update(['image' => 'items/existing.png']);
    Livewire::test(ItemPhotos::class, ['item' => $this->item])->call('importCover')->assertHasNoErrors();
    expect(ItemPhoto::count())->toBe(1)->and($this->item->fresh()->image)->toBe('items/existing.png');
    Storage::disk('public')->assertExists('items/existing.png');
});

test('reference uploads reject non-images and enforce the item photo limit', function () {
    Livewire::test(ItemPhotos::class, ['item' => $this->item])
        ->set('uploads', [UploadedFile::fake()->create('bad.txt', 1, 'text/plain')])
        ->call('saveUploads')->assertHasErrors();
    $store = app(ItemPhotoStore::class);
    for ($i = 0; $i < 20; $i++) {
        $store->add($this->item, visionTestFile(10 + $i));
    }
    expect(fn () => $store->add($this->item, visionTestFile(200)))
        ->toThrow(\Illuminate\Validation\ValidationException::class);
    expect(ItemPhoto::count())->toBe(20);
});

test('another shop cannot view, retry, delete or index a reference photo', function () {
    $other = Tenant::factory()->create(['telegram_enabled' => true, 'ai_enabled' => true]);
    $foreign = Tenancy::runAs($other->id, function () {
        $item = Item::create(['name' => 'Secret item', 'code' => 'SECRET', 'input_date' => now(),
            'quantity' => 0, 'left_stock' => 0, 'each_price' => 0, 'total_cost_price' => 0]);
        return app(ItemPhotoStore::class)->add($item, visionTestFile());
    });
    $this->get(route('items.photos', $foreign->item_id))->assertNotFound();
    $this->get(route('items.photos.image', $foreign))->assertNotFound();
    expect(fn () => Livewire::test(ItemPhotos::class, ['item' => $this->item])->call('deletePhoto', $foreign->id))
        ->toThrow(\Illuminate\Database\Eloquent\ModelNotFoundException::class);
    expect(fn () => Livewire::test(ItemPhotos::class, ['item' => $this->item])->call('retry', $foreign->id))
        ->toThrow(\Illuminate\Database\Eloquent\ModelNotFoundException::class);
    (new IndexItemPhoto($this->tenant->id, $foreign->id))->handle(app(VisionClient::class));
    Http::assertNothingSent();
});

test('private thumbnails require permission and removing a photo removes access', function () {
    $photo = visionReference();
    $this->get(route('items.photos.image', $photo))->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
    Livewire::test(ItemPhotos::class, ['item' => $this->item])->call('deletePhoto', $photo->id)->assertHasNoErrors();
    $this->get(route('items.photos.image', $photo))->assertNotFound();
    expect(ItemPhoto::count())->toBe(0);
});

test('shop feature and item permissions protect every upload entry point', function () {
    $this->tenant->update(['ai_enabled' => false]);
    $this->get(route('items.photos', $this->item))->assertForbidden();
    $this->tenant->update(['ai_enabled' => true]);
    $staff = User::factory()->create(['tenant_id' => $this->tenant->id,
        'role_id' => Role::firstOrCreate(['name' => 'staff'])->id]);
    $this->actingAs($staff)->get(route('items.photos', $this->item))->assertForbidden();
    Queue::assertNothingPushed();
    Http::assertNothingSent();
});

test('the worker stores a validated vector and skips duplicate deliveries', function () {
    visionFakeHttp();
    $photo = app(ItemPhotoStore::class)->add($this->item, visionTestFile());
    $job = new IndexItemPhoto($this->tenant->id, $photo->id);
    $job->handle(app(VisionClient::class));
    $job->handle(app(VisionClient::class));
    expect($photo->fresh()->status)->toBe('ready')
        ->and($photo->fresh()->vector)->toHaveCount(512)
        ->and($photo->fresh()->toArray())->not->toHaveKey('vector')
        ->and(visionCalls())->toHaveCount(1);
});

test('poor reference photos are flagged and excluded from search', function () {
    visionFakeHttp(null, ['blurry' => true]);
    $photo = app(ItemPhotoStore::class)->add($this->item, visionTestFile());
    (new IndexItemPhoto($this->tenant->id, $photo->id))->handle(app(VisionClient::class));
    expect($photo->fresh()->status)->toBe('failed')->and($photo->fresh()->error_code)->toBe('quality')
        ->and($photo->fresh()->vector)->toBeNull()
        ->and(app(PhotoMatcher::class)->match(visionTestVector(), $this->settings)['matches'])->toBeEmpty();
});

test('a feature switch during indexing discards the result', function () {
    visionFakeHttp(fn () => $this->tenant->update(['ai_enabled' => false]));
    $photo = app(ItemPhotoStore::class)->add($this->item, visionTestFile());
    (new IndexItemPhoto($this->tenant->id, $photo->id))->handle(app(VisionClient::class));
    expect($photo->fresh()->status)->toBe('failed')->and($photo->fresh()->vector)->toBeNull();
});

test('a deleted reference is not recreated by an in-flight worker', function () {
    $photo = app(ItemPhotoStore::class)->add($this->item, visionTestFile());
    visionFakeHttp(fn () => $photo->delete());
    (new IndexItemPhoto($this->tenant->id, $photo->id))->handle(app(VisionClient::class));
    expect(ItemPhoto::find($photo->id))->toBeNull();
});

test('matches use the best photo per item, detect ambiguity and ignore stale models', function () {
    $a = visionReference($this->item, 0.95, 30);
    visionReference($this->item, 0.8, 40);
    $other = Item::create(['name' => 'Scarf', 'code' => 'SC-1', 'input_date' => now(),
            'quantity' => 0, 'left_stock' => 0, 'each_price' => 0, 'total_cost_price' => 0]);
    $b = visionReference($other, 0.87, 90);
    $matcher = app(PhotoMatcher::class);
    $found = $matcher->match(visionTestVector(), $this->settings);
    expect($found['certain'])->toBeTrue()->and($found['matches']->pluck('id')->all())->toBe([$this->item->id]);
    $b->forceFill(['vector' => visionTestVector(0.94)])->save();
    expect($matcher->match(visionTestVector(), $this->settings)['certain'])->toBeFalse()
        ->and($matcher->match(visionTestVector(), $this->settings)['matches'])->toHaveCount(2);
    $a->forceFill(['model' => 'old-model'])->save();
    $b->forceFill(['model' => 'old-model'])->save();
    $this->item->photos()->where('id', '!=', $a->id)->update(['model' => 'old-model']);
    expect($matcher->match(visionTestVector(), $this->settings)['matches'])->toBeEmpty();
});

test('queued Telegram photos return real shop prices after matching', function () {
    visionReference();
    visionFakeHttp();
    $message = visionIncomingPhoto();
    Queue::assertPushed(SearchTelegramPhoto::class, 1);
    expect(visionCalls())->toBeEmpty();
    visionRunPhoto($message);
    $answer = TelegramMessage::where('direction', 'out')->latest('id')->firstOrFail();
    expect($answer->text)->toContain('Cotton Shirt', '13,000')
        ->and($answer->text)->not->toContain('7000')
        ->and($answer->meta['resolved_by'])->toBe('vision')
        ->and($message->fresh()->meta['photo_search'])->toBe('done');
});

test('duplicate Telegram photo updates are processed once', function () {
    visionReference();
    visionFakeHttp();
    $message = visionIncomingPhoto(99);
    visionIncomingPhoto(99);
    Queue::assertPushed(SearchTelegramPhoto::class, 1);
    visionRunPhoto($message);
    visionRunPhoto($message->fresh());
    expect(visionCalls())->toHaveCount(1);
});

test('staff takeover before image search prevents automatic answers', function () {
    visionReference();
    visionFakeHttp();
    $message = visionIncomingPhoto();
    $message->customer->update(['mode' => 'staff']);
    visionRunPhoto($message);
    expect(visionCalls())->toBeEmpty()->and(TelegramMessage::where('direction', 'out')->count())->toBe(0);
});

test('ambiguous photo matches offer choices instead of claiming an exact item', function () {
    visionReference($this->item, 0.95);
    $other = Item::create(['name' => 'Similar Shirt', 'code' => 'CT-2', 'input_date' => now(),
            'quantity' => 0, 'left_stock' => 0, 'each_price' => 0, 'total_cost_price' => 0]);
    visionReference($other, 0.94, 70);
    visionFakeHttp();
    $message = visionIncomingPhoto();
    visionRunPhoto($message);
    $answer = TelegramMessage::where('direction', 'out')->latest('id')->firstOrFail();
    expect($answer->meta['reply'])->toBe('choose')->and($answer->meta['item_ids'])->toHaveCount(2);
});

test('photo search keeps other shops and unrelated items out of replies', function () {
    visionReference($this->item, 0.1);
    $other = Tenant::factory()->create(['telegram_enabled' => true, 'ai_enabled' => true]);
    Tenancy::runAs($other->id, function () {
        $secret = Item::create(['name' => 'Other shop secret', 'code' => 'OTHER', 'input_date' => now(),
            'quantity' => 0, 'left_stock' => 0, 'each_price' => 0, 'total_cost_price' => 0]);
        visionReference($secret, 1);
    });
    visionFakeHttp();
    $message = visionIncomingPhoto();
    visionRunPhoto($message);
    $answer = TelegramMessage::where('direction', 'out')->latest('id')->firstOrFail();
    expect($answer->meta['reply'])->toBe('photo_not_found')->and($answer->text)->not->toContain('Other shop secret');
});

test('low quality customer photos get retake guidance instead of prices', function () {
    visionReference();
    visionFakeHttp(null, ['too_dark' => true]);
    $message = visionIncomingPhoto();
    visionRunPhoto($message);
    expect(TelegramMessage::where('direction', 'out')->latest('id')->firstOrFail()->meta['reply'])->toBe('photo_quality');
});

test('the shop bot opt-in is required for image searches', function () {
    visionReference();
    $this->bot->update(['ai_enabled' => false]);
    visionFakeHttp();
    visionIncomingPhoto();
    Queue::assertNotPushed(SearchTelegramPhoto::class);
    expect(visionCalls())->toBeEmpty();
});

test('reference retry requeues failed photos and ignores active work', function () {
    $photo = app(ItemPhotoStore::class)->add($this->item, visionTestFile());
    app(ItemPhotoStore::class)->retry($photo);
    Queue::assertPushed(IndexItemPhoto::class, 1);
    $photo->forceFill(['status' => 'failed', 'error_code' => 'connection'])->save();
    Livewire::test(ItemPhotos::class, ['item' => $this->item])->call('retry', $photo->id)->assertHasNoErrors();
    expect($photo->fresh()->status)->toBe('pending')->and($photo->fresh()->error_code)->toBeNull();
    Queue::assertPushed(IndexItemPhoto::class, 2);
});

test('disabled photo search never calls Lambda from an index worker', function () {
    $photo = app(ItemPhotoStore::class)->add($this->item, visionTestFile());
    $this->settings->update(['vision_enabled' => false]);
    (new IndexItemPhoto($this->tenant->id, $photo->id))->handle(app(VisionClient::class));
    expect($photo->fresh()->status)->toBe('failed')->and($photo->fresh()->error_code)->toBe('disabled');
    Http::assertNothingSent();
});

test('reference indexing and Telegram searches share a tenant rate limit', function () {
    visionFakeHttp();
    visionReference();
    $photo = app(ItemPhotoStore::class)->add($this->item, visionTestFile(65));
    $message = visionIncomingPhoto();
    for ($i = 0; $i < 30; $i++) {
        \Illuminate\Support\Facades\RateLimiter::hit('vision-embed:'.$this->tenant->id, 60);
    }
    (new IndexItemPhoto($this->tenant->id, $photo->id))->handle(app(VisionClient::class));
    visionRunPhoto($message);
    expect($photo->fresh()->error_code)->toBe('rate')->and(visionCalls())->toBeEmpty();
});


test('staff takeover during image search prevents the final answer', function () {
    visionReference();
    visionFakeHttp(fn () => TelegramCustomer::where('chat_id', 777)->update(['mode' => 'staff']));
    $message = visionIncomingPhoto();
    visionRunPhoto($message);
    expect(visionCalls())->toHaveCount(1)->and(TelegramMessage::where('direction', 'out')->count())->toBe(0);
});

test('wiping one shop removes only its reference rows and private files', function () {
    $own = visionReference();
    $other = Tenant::factory()->create(['telegram_enabled' => true, 'ai_enabled' => true]);
    $foreign = Tenancy::runAs($other->id, function () {
        $item = Item::create(['name' => 'Keep me', 'code' => 'KEEP', 'input_date' => now(),
            'quantity' => 0, 'left_stock' => 0, 'each_price' => 0, 'total_cost_price' => 0]);
        return app(ItemPhotoStore::class)->add($item, visionTestFile(180));
    });
    \App\Support\ItemCleaner::wipeAll();
    expect(ItemPhoto::count())->toBe(0);
    Storage::disk('local')->assertMissing($own->path);
    Storage::disk('local')->assertExists($foreign->path);
    Tenancy::runAs($other->id, function () use ($foreign) {
        expect(ItemPhoto::find($foreign->id))->not->toBeNull();
    });
});
