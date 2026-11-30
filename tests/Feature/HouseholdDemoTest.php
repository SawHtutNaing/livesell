<?php

use App\Jobs\IndexItemPhoto;
use App\Livewire\Tenants;
use App\Models\Buyer;
use App\Models\Category;
use App\Models\ExpenseDetail;
use App\Models\Invoice;
use App\Models\Item;
use App\Models\ItemAlias;
use App\Models\ItemPhoto;
use App\Models\PlatformAiSetting;
use App\Models\Role;
use App\Models\Setting;
use App\Models\TelegramBot;
use App\Models\Tenant;
use App\Models\User;
use App\Support\DemoShopData;
use App\Support\Features;
use App\Support\HouseholdDemoData;
use App\Support\HouseholdDemoPhotos;
use App\Support\Permissions;
use App\Support\Telegram\ItemFinder;
use App\Support\Tenancy;
use App\Support\Vision\ItemPhotoStore;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function () {
    $this->withoutVite();
    Http::preventStrayRequests();
    Queue::fake();
    Storage::fake('local');
    Storage::fake('public');
    Features::flush();
    Permissions::flush();
    Role::firstOrCreate(['name' => 'admin']);
    $this->tenant = Tenant::factory()->create(['telegram_enabled' => true, 'ai_enabled' => true]);
    $this->user = User::factory()->create(['tenant_id' => $this->tenant->id]);
    $this->boss = User::factory()->create(['tenant_id' => null]);
    $this->boss->forceFill(['is_super_admin' => true])->save();
    PlatformAiSetting::current()->update(['vision_enabled' => true,
        'vision_url' => 'https://demotest.lambda-url.ap-southeast-1.on.aws/',
        'vision_token' => 'demo_private_test_token_123456789']);
});

afterEach(function () {
    Features::flush();
    Permissions::flush();
});

function householdTestJpeg(): string
{
    $image = imagecreatetruecolor(320, 400);
    imagefill($image, 0, 0, imagecolorallocate($image, 120, 140, 170));
    ob_start();
    imagejpeg($image);
    $bytes = ob_get_clean();
    imagedestroy($image);

    return $bytes;
}

test('super admins can choose a new five item household demo', function () {
    Livewire::actingAs($this->boss)->test(Tenants::class)->call('create')
        ->set('name', 'Household sample shop')->set('admin_name', 'Demo Admin')
        ->set('admin_email', 'household@example.com')->set('admin_password', 'password123')
        ->set('demo_catalog', 'household')->call('save')->assertHasNoErrors();
    $tenant = Tenant::where('name', 'Household sample shop')->firstOrFail();
    expect($tenant->demo_profile)->toBe('household');
    Tenancy::runAs($tenant->id, function () {
        expect(Item::count())->toBe(5)->and(ItemAlias::count())->toBe(26)
            ->and(Invoice::count())->toBe(0)->and(ItemPhoto::count())->toBe(0)
            ->and(Item::where('has_variants', true)->count())->toBe(0)
            ->and(Setting::first()->variant_size)->toBeFalse();
        foreach (HouseholdDemoData::catalog() as $sample) {
            $item = Item::where('code', $sample['code'])->firstOrFail();
            expect($item->aliases()->pluck('alias')->all())->toEqualCanonicalizing($sample['aliases'])
                ->and($item->left_stock)->toBe($sample['stock'])
                ->and($item->defaultVariant()->left_stock)->toBe($sample['stock'])
                ->and((float) $item->unitPrices()->whereHas('unit', fn ($q) => $q->where('name', 'လက်လီ'))->value('price'))->toBe((float) $sample['price']);
        }
    });
    Queue::assertNothingPushed();
    Http::assertNothingSent();
});

test('household aliases match Burmese and English customer questions', function (string $question, string $code) {
    HouseholdDemoData::seed($this->tenant, $this->user);
    $this->actingAs($this->user);
    expect(ItemFinder::search($question)['matches']->pluck('code')->all())->toBe([$code]);
    Http::assertNothingSent();
})->with([
    ['ရေနွေးအိုးရှိလား', 'HH-001'], ['electric kettle price', 'HH-001'],
    ['ထမင်းအိုးဘယ်လောက်လဲ', 'HH-002'], ['rice cooker', 'HH-002'],
    ['ပန်ကာရှိလား', 'HH-003'], ['desk fan', 'HH-003'],
    ['ဒယ်အိုးဘယ်လောက်လဲ', 'HH-004'], ['frying pan price', 'HH-004'],
    ['ကော်ဖီခွက်ရှိလား', 'HH-005'], ['coffee mug', 'HH-005'],
]);

test('the demo modal shows the five photos, aliases and correct shop command', function () {
    Livewire::actingAs($this->boss)->test(Tenants::class)->call('openDemo', $this->tenant->id)
        ->assertSee('Change demo database')->assertSee('HH-001')->assertSee('HH-005')
        ->assertSee('electric kettle')->assertSee('rice cooker')->assertSee('coffee mug')
        ->assertSee('php artisan app:demo-photos '.$this->tenant->id.' --index')
        ->assertSee('CC BY-SA 4.0')->assertSee('Photo source');
    Http::assertNothingSent();
});

test('replacing a catalog requires the selected shop confirmation', function () {
    HouseholdDemoData::seed($this->tenant, $this->user);
    $first = Tenancy::runAs($this->tenant->id, fn () => Item::firstOrFail()->id);
    Livewire::actingAs($this->boss)->test(Tenants::class)->call('openDemo', $this->tenant->id)
        ->call('changeDemo')->assertHasErrors('demoConfirmed');
    expect(Tenancy::runAs($this->tenant->id, fn () => Item::firstOrFail()->id))->toBe($first);
});

test('replacing an old demo clears only that shops business data and photos', function () {
    DemoShopData::seed($this->tenant, $this->user);
    $other = Tenant::factory()->create();
    $otherUser = User::factory()->create(['tenant_id' => $other->id]);
    HouseholdDemoData::seed($other, $otherUser);
    $this->actingAs($this->user);
    $item = Item::firstOrFail();
    Storage::disk('public')->put('items/old-cover.jpg', householdTestJpeg());
    $item->update(['image' => 'items/old-cover.jpg']);
    $oldPhoto = app(ItemPhotoStore::class)->add($item, UploadedFile::fake()->createWithContent('old.jpg', householdTestJpeg()));
    Setting::first()->update(['logo' => 'keep-logo.png', 'phone_number' => '09-123456789']);
    $bot = TelegramBot::create(['token' => '123456:DEMO_FAKE_TEST_TOKEN', 'webhook_secret' => 'keep-secret',
        'connected_at' => now(), 'ai_enabled' => true]);
    $otherIds = Tenancy::runAs($other->id, fn () => Item::pluck('id')->all());

    Livewire::actingAs($this->boss)->test(Tenants::class)->call('openDemo', $this->tenant->id)
        ->set('demoConfirmed', true)->call('changeDemo')->assertHasNoErrors()->assertSet('demoOpen', false);

    Tenancy::runAs($this->tenant->id, function () use ($bot) {
        expect(Item::count())->toBe(5)->and(ItemAlias::count())->toBe(26)
            ->and(Invoice::count())->toBe(0)->and(Buyer::count())->toBe(0)
            ->and(ExpenseDetail::count())->toBe(0)->and(ItemPhoto::count())->toBe(0)
            ->and(Category::count())->toBe(3)->and(Setting::first()->logo)->toBe('keep-logo.png')
            ->and(Setting::first()->phone_number)->toBe('09-123456789')
            ->and($bot->fresh()->token)->toBe('123456:DEMO_FAKE_TEST_TOKEN');
    });
    expect($this->tenant->fresh()->telegram_enabled)->toBeTrue()
        ->and($this->tenant->fresh()->ai_enabled)->toBeTrue()
        ->and($this->user->fresh())->not->toBeNull()
        ->and(Tenancy::runAs($other->id, fn () => Item::pluck('id')->all()))->toBe($otherIds);
    Storage::disk('public')->assertMissing('items/old-cover.jpg');
    Storage::disk('local')->assertMissing($oldPhoto->path);
    Http::assertNothingSent();
});

class InvalidHouseholdDemoDataForTest extends HouseholdDemoData
{
    public static function catalog(): array
    {
        return [array_replace(parent::catalog()[0], ['aliases' => ['']])];
    }
}

test('a failed replacement rolls back the catalog and keeps its old files', function () {
    HouseholdDemoData::seed($this->tenant, $this->user);
    $this->actingAs($this->user);
    $item = Item::firstOrFail();
    Storage::disk('public')->put('items/keep-cover.jpg', householdTestJpeg());
    $item->update(['image' => 'items/keep-cover.jpg']);
    $ids = Item::pluck('id')->all();
    expect(fn () => InvalidHouseholdDemoDataForTest::replace($this->tenant, $this->user))
        ->toThrow(\Illuminate\Validation\ValidationException::class);
    expect(Item::pluck('id')->all())->toBe($ids)->and(ItemAlias::count())->toBe(26);
    Storage::disk('public')->assertExists('items/keep-cover.jpg');
});

test('shop users cannot open or invoke demo replacement actions', function () {
    $this->actingAs($this->user)->get(route('tenants.index'))->assertForbidden();
    foreach (['changeDemo', 'closeDemo'] as $action) {
        $page = Livewire::actingAs($this->boss)->test(Tenants::class)->call('openDemo', $this->tenant->id)
            ->set('demoConfirmed', true);
        $this->actingAs($this->user);
        $page->call($action)->assertForbidden();
    }
    $page = Livewire::actingAs($this->boss)->test(Tenants::class);
    $this->actingAs($this->user);
    $page->call('openDemo', $this->tenant->id)->assertForbidden();
});

test('a new shop refuses unknown demo catalog names', function () {
    Livewire::actingAs($this->boss)->test(Tenants::class)->call('create')
        ->set('name', 'Bad catalog')->set('admin_name', 'Admin')->set('admin_email', 'bad-demo@example.com')
        ->set('admin_password', 'password123')->set('demo_catalog', 'unknown')
        ->call('save')->assertHasErrors('demo_catalog');
    expect(Tenant::where('name', 'Bad catalog')->exists())->toBeFalse();
});

test('download only saves cover images and does not queue Lambda work', function () {
    HouseholdDemoData::seed($this->tenant, $this->user);
    Http::fake(['https://upload.wikimedia.org/*' => Http::response(householdTestJpeg(), 200, ['Content-Type' => 'image/jpeg'])]);
    $this->artisan('app:demo-photos', ['tenant' => $this->tenant->id])->assertSuccessful();
    Http::assertSentCount(5);
    Tenancy::runAs($this->tenant->id, function () {
        expect(Item::whereNotNull('image')->count())->toBe(5)->and(ItemPhoto::count())->toBe(0);
        foreach (Item::all() as $item) {
            Storage::disk('public')->assertExists($item->image);
        }
    });
    Queue::assertNothingPushed();
});

test('indexing attaches five private photos with no duplicate downloads or jobs', function () {
    HouseholdDemoData::seed($this->tenant, $this->user);
    Http::fake(['https://upload.wikimedia.org/*' => Http::response(householdTestJpeg())]);
    $this->artisan('app:demo-photos', ['tenant' => $this->tenant->id, '--index' => true])->assertSuccessful();
    $this->artisan('app:demo-photos', ['tenant' => $this->tenant->id, '--index' => true])->assertSuccessful();
    Http::assertSentCount(5);
    Queue::assertPushed(IndexItemPhoto::class, 5);
    Tenancy::runAs($this->tenant->id, function () {
        expect(ItemPhoto::count())->toBe(5);
        foreach (HouseholdDemoData::catalog() as $sample) {
            expect(Item::where('code', $sample['code'])->first()->left_stock)->toBe($sample['stock']);
        }
    });
});

test('the photo command never touches shops without the household preset', function () {
    $this->artisan('app:demo-photos', ['tenant' => $this->tenant->id])->assertFailed();
    Http::assertNothingSent();
    Queue::assertNothingPushed();
});

test('indexing checks feature switches before downloading photos', function () {
    HouseholdDemoData::seed($this->tenant, $this->user);
    $this->tenant->update(['ai_enabled' => false]);
    $this->artisan('app:demo-photos', ['tenant' => $this->tenant->id, '--index' => true])->assertFailed();
    Http::assertNothingSent();
    Queue::assertNothingPushed();
});

test('bad source responses cannot be saved as item images', function () {
    HouseholdDemoData::seed($this->tenant, $this->user);
    Http::fake(['*' => Http::response('<html>Not a photo</html>')]);
    $this->artisan('app:demo-photos', ['tenant' => $this->tenant->id])->assertFailed();
    expect(Tenancy::runAs($this->tenant->id, fn () => Item::whereNotNull('image')->count()))->toBe(0);
    Queue::assertNothingPushed();
});

test('a partial source failure is recoverable without reindexing successful photos', function () {
    HouseholdDemoData::seed($this->tenant, $this->user);
    $fail = true;
    Http::fake(function ($request) use (&$fail) {
        return Http::response($fail && str_contains($request->url(), 'Rice-cooker') ? 'not an image' : householdTestJpeg());
    });
    $this->artisan('app:demo-photos', ['tenant' => $this->tenant->id, '--index' => true])->assertFailed();
    $fail = false;
    $this->artisan('app:demo-photos', ['tenant' => $this->tenant->id, '--index' => true])->assertSuccessful();
    Queue::assertPushed(IndexItemPhoto::class, 5);
    Http::assertSentCount(6);
});
