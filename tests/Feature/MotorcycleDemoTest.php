<?php

use App\Livewire\Tenants;
use App\Models\Buyer;
use App\Models\Category;
use App\Models\ExpenseDetail;
use App\Models\Invoice;
use App\Models\Item;
use App\Models\ItemAlias;
use App\Models\Purchase;
use App\Models\Role;
use App\Models\Setting;
use App\Models\Supplier;
use App\Models\TelegramBot;
use App\Models\Tenant;
use App\Models\User;
use App\Support\HouseholdDemoData;
use App\Support\MotorcycleDemoData;
use App\Support\Tenancy;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

beforeEach(function () {
    $this->withoutVite();
    Http::preventStrayRequests();
    Queue::fake();
    Storage::fake('public');
    Storage::fake('local');
    Role::firstOrCreate(['name' => 'admin']);
    $this->tenant = Tenant::factory()->create();
    $this->admin = User::factory()->create(['tenant_id' => $this->tenant->id]);
    $this->boss = User::factory()->create(['tenant_id' => null]);
    $this->boss->forceFill(['is_super_admin' => true])->save();
});

test('a super admin can create a motorcycle parts shop with working sales and stock data', function () {
    Livewire::actingAs($this->boss)->test(Tenants::class)->call('create')
        ->assertSee('Motorcycle parts demo (24 items and sales history)')
        ->set('name', 'Motorcycle demo shop')->set('admin_name', 'Demo Admin')
        ->set('admin_email', 'motorcycle@example.com')->set('admin_password', 'password123')
        ->set('demo_catalog', 'motorcycle')->call('save')->assertHasNoErrors();

    $tenant = Tenant::where('name', 'Motorcycle demo shop')->firstOrFail();
    expect($tenant->demo_profile)->toBe('motorcycle');
    Tenancy::runAs($tenant->id, function () {
        expect(Item::count())->toBe(24)->and(Category::count())->toBe(8)
            ->and(ItemAlias::count())->toBe(72)->and(Buyer::count())->toBe(30)
            ->and(Supplier::count())->toBe(3)->and(Purchase::count())->toBeGreaterThan(0)
            ->and(Invoice::count())->toBeGreaterThan(150)
            ->and(ExpenseDetail::count())->toBeGreaterThan(20)
            ->and(Item::where('left_stock', '<', 0)->count())->toBe(0)
            ->and(Item::where('has_variants', true)->count())->toBe(0)
            ->and(Setting::first()->variant_size)->toBeFalse()
            ->and(Setting::first()->shop_name_title_two)->toBe('Motorcycle Spare Parts');
        foreach (MotorcycleDemoData::catalog() as $sample) {
            $item = Item::where('code', $sample['code'])->firstOrFail();
            expect($item->aliases()->pluck('alias')->all())->toEqualCanonicalizing($sample['aliases'])
                ->and($item->unitPrices()->count())->toBe(3)
                ->and((float) $item->unitPrices()->whereHas('unit', fn ($q) => $q->where('name', 'လက်လီ'))->value('price'))
                ->toBe((float) $sample['price']);
        }
        foreach (Invoice::with('items')->where('invoice_type', 'sell')->limit(20)->get() as $invoice) {
            expect((float) $invoice->total_price)
                ->toBe((float) $invoice->items->sum(fn ($line) => $line->quantity * $line->each_price));
        }
        expect(Supplier::where('name', 'like', '%Fashion%')->exists())->toBeFalse();
    });
    expect(Tenancy::runAs($this->tenant->id, fn () => Item::count()))->toBe(0);
    Http::assertNothingSent();
    Queue::assertNothingPushed();
});

test('motorcycle demo replacement previews the catalog and requires fresh confirmation when it changes', function () {
    HouseholdDemoData::seed($this->tenant, $this->admin);
    $ids = Tenancy::runAs($this->tenant->id, fn () => Item::pluck('id')->all());

    Livewire::actingAs($this->boss)->test(Tenants::class)->call('openDemo', $this->tenant->id)
        ->set('demoConfirmed', true)->set('demoReplacementCatalog', 'motorcycle')
        ->assertSet('demoConfirmed', false)->assertSee('MC-001')->assertSee('MC-024')
        ->assertSee('spark plug')->assertSee('Apply motorcycle parts demo')
        ->assertDontSee('php artisan app:demo-photos')
        ->call('changeDemo')->assertHasErrors('demoConfirmed');

    expect(Tenancy::runAs($this->tenant->id, fn () => Item::pluck('id')->all()))->toBe($ids);
});

test('replacing with motorcycle data keeps other shops, users, settings and Telegram connections', function () {
    HouseholdDemoData::seed($this->tenant, $this->admin);
    $other = Tenant::factory()->create();
    $otherUser = User::factory()->create(['tenant_id' => $other->id]);
    HouseholdDemoData::seed($other, $otherUser);
    $otherIds = Tenancy::runAs($other->id, fn () => Item::pluck('id')->all());
    Tenancy::runAs($this->tenant->id, function () {
        Setting::first()->update(['logo' => 'keep.png', 'phone_number' => '09-123456789']);
        TelegramBot::create(['token' => '123456:DEMO_TEST_TOKEN', 'webhook_secret' => 'keep-secret']);
    });

    Livewire::actingAs($this->boss)->test(Tenants::class)->call('openDemo', $this->tenant->id)
        ->set('demoReplacementCatalog', 'motorcycle')->set('demoConfirmed', true)
        ->call('changeDemo')->assertHasNoErrors()->assertSet('demoOpen', false);

    Tenancy::runAs($this->tenant->id, function () {
        expect(Item::count())->toBe(24)->and(Category::count())->toBe(8)
            ->and(Item::where('code', 'like', 'HH-%')->count())->toBe(0)
            ->and(Setting::first()->logo)->toBe('keep.png')
            ->and(Setting::first()->phone_number)->toBe('09-123456789')
            ->and(TelegramBot::first()->token)->toBe('123456:DEMO_TEST_TOKEN');
    });
    expect($this->tenant->fresh()->demo_profile)->toBe('motorcycle')
        ->and($this->admin->fresh())->not->toBeNull()
        ->and(Tenancy::runAs($other->id, fn () => Item::pluck('id')->all()))->toBe($otherIds);
    Http::assertNothingSent();
});

test('unknown replacement catalogs are rejected before changing business data', function () {
    HouseholdDemoData::seed($this->tenant, $this->admin);
    $ids = Tenancy::runAs($this->tenant->id, fn () => Item::pluck('id')->all());
    Livewire::actingAs($this->boss)->test(Tenants::class)->call('openDemo', $this->tenant->id)
        ->set('demoReplacementCatalog', 'invalid')->set('demoConfirmed', true)
        ->call('changeDemo')->assertHasErrors('demoReplacementCatalog');
    expect(Tenancy::runAs($this->tenant->id, fn () => Item::pluck('id')->all()))->toBe($ids);
});

test('motorcycle seeding refuses existing items or an admin from another tenant', function () {
    HouseholdDemoData::seed($this->tenant, $this->admin);
    expect(fn () => MotorcycleDemoData::seed($this->tenant, $this->admin))->toThrow(ValidationException::class);
    expect(fn () => MotorcycleDemoData::replace($this->tenant, $this->boss))
        ->toThrow(\Symfony\Component\HttpKernel\Exception\HttpException::class);
    expect(Tenancy::runAs($this->tenant->id, fn () => Item::count()))->toBe(5);
});

class InvalidMotorcycleDemoDataForTest extends MotorcycleDemoData
{
    protected const ALIASES = ['MC-001' => ['']];
}

test('a failed motorcycle replacement restores the previous catalog and profile', function () {
    HouseholdDemoData::seed($this->tenant, $this->admin);
    $ids = Tenancy::runAs($this->tenant->id, fn () => Item::pluck('id')->all());
    expect(fn () => InvalidMotorcycleDemoDataForTest::replace($this->tenant, $this->admin))
        ->toThrow(ValidationException::class);
    expect(Tenancy::runAs($this->tenant->id, fn () => Item::pluck('id')->all()))->toBe($ids)
        ->and($this->tenant->fresh()->demo_profile)->toBe('household');
});
