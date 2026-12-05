<?php

use App\Livewire\Items;
use App\Livewire\ItemForm;
use App\Models\{Buyer, Category, Invoice, Item, ItemLog, ItemUnit, Owner, Role, Setting, Tenant, Unit, User};
use App\Support\{DemoShopData, EainoonarStock, Tenancy};
use Illuminate\Support\Facades\{DB, Event, Storage};
use Livewire\Livewire;

beforeEach(function () {
    $this->withoutVite();
    Storage::fake('local');
    Role::firstOrCreate(['name' => 'admin']);
    $this->tenant = Tenant::factory()->create(['name' => 'Eain Noonar']);
    $this->admin = User::factory()->create(['tenant_id' => $this->tenant->id]);
});

test('the reviewed PDF catalog contains exactly the requested code name category unit and stock fields', function () {
    $catalog = EainoonarStock::catalog();
    expect($catalog['items'])->toHaveCount(242)
        ->and(EainoonarStock::totals($catalog['items']))->toBe(['Dz' => 2954, 'Pcs' => 3755]);
    $rows = collect($catalog['items'])->keyBy('code');
    expect(array_keys($rows['Ble00013']))->toBe(['code', 'name', 'category', 'unit', 'stock'])
        ->and($rows['Ble00013'])->toBe(['code' => 'Ble00013', 'name' => 'ယိုလေး - Belle', 'category' => 'Belle', 'unit' => 'Dz', 'stock' => 60])
        ->and($rows['KK 00081']['stock'])->toBe(263)
        ->and($rows['PPL00102']['name'])->toBe('9307 ဒေါက်ခြင်း (လတ်) လေးထောင့်ဆွဲခြင်း - popular')
        ->and($rows['TUN00238']['category'])->toBe('ထွန်း');
});

test('reset backs up old business data then imports 242 items with independent units and no purchase history', function () {
    DemoShopData::seed($this->tenant, $this->admin);
    $other = Tenant::factory()->create();
    $otherItem = Tenancy::runAs($other->id, fn () => Item::create(['name' => 'Keep', 'code' => 'KEEP', 'input_date' => now(),
        'quantity' => 2, 'left_stock' => 2, 'each_price' => 10, 'total_cost_price' => 20]));
    $oldBuyerIds = Tenancy::runAs($this->tenant->id, fn () => Buyer::pluck('id')->all());
    $result = EainoonarStock::resetAndImport($this->tenant->id);
    $backup = json_decode(gzdecode(Storage::disk('local')->get($result['backup_path'])), true, 512, JSON_THROW_ON_ERROR);
    expect($backup['tenant_id'])->toBe($this->tenant->id)
        ->and($backup['tables']['items'])->toHaveCount(24)
        ->and(count($backup['tables']['invoices']))->toBeGreaterThan(100)
        ->and($result['categories'])->toBe(52);
    $this->actingAs($this->admin);
    expect(Item::count())->toBe(242)->and(ItemUnit::count())->toBe(484)
        ->and(Unit::pluck('name')->sort()->values()->all())->toBe(['Dz', 'Pcs'])
        ->and(Category::count())->toBe(52)->and(Invoice::count())->toBe(0)
        ->and(Buyer::count())->toBe(0)->and(DB::table('purchases')->where('tenant_id', $this->tenant->id)->count())->toBe(0)->and(ItemLog::count())->toBe(0)
        ->and(DB::table('buyers')->whereIn('id', $oldBuyerIds)->count())->toBe(0)
        ->and(Setting::count())->toBe(1)->and(User::find($this->admin->id))->not->toBeNull();
    $item = Item::where('code', 'Ble00013')->firstOrFail();
    $units = $item->unitPrices()->with('unit')->get()->keyBy(fn ($r) => $r->unit->name);
    expect($item->category->name)->toBe('Belle')->and($item->input_date->format('Y-m-d'))->toBe('2026-11-21')
        ->and($units['Dz']->left_stock)->toBe(60)->and($units['Pcs']->left_stock)->toBe(0)
        ->and((float) $units['Dz']->price)->toBe(0.0)->and((float) $units['Dz']->cost_price)->toBe(0.0)
        ->and($units['Dz']->medium_price)->toBeNull()->and($units['Dz']->wholesale_price)->toBeNull()
        ->and(Tenancy::runAs($other->id, fn () => Item::find($otherItem->id)->left_stock))->toBe(2);
    // Re-running must not erase new invoices/customers or a price edited after the import.
    $units['Dz']->update(['price' => 500]);
    Buyer::create(['name' => 'New customer']);
    expect(EainoonarStock::resetAndImport($this->tenant->id))->toBe(['already_imported' => true])
        ->and(Buyer::count())->toBe(1)->and((float) $units['Dz']->fresh()->price)->toBe(500.0)
        ->and(Storage::disk('local')->allFiles('eainoonar-backups'))->toHaveCount(1);
});

test('an import error rolls the entire reset back', function () {
    $old = Tenancy::runAs($this->tenant->id, fn () => Item::create(['name' => 'Original', 'code' => 'ORIGINAL', 'input_date' => now(),
        'quantity' => 8, 'left_stock' => 8, 'each_price' => 10, 'total_cost_price' => 80]));
    Event::listen('eloquent.creating: '.Item::class, function (Item $item) {
        if ($item->code === 'CK00032') { throw new RuntimeException('Simulated import failure'); }
    });
    expect(fn () => EainoonarStock::resetAndImport($this->tenant->id))->toThrow(RuntimeException::class, 'Simulated import failure');
    expect(Item::withoutGlobalScopes()->count())->toBe(1)
        ->and($old->fresh()->left_stock)->toBe(8)
        ->and(DB::table('inventory_imports')->count())->toBe(0);
});

test('the command previews by default and refuses to guess between shop accounts', function () {
    $this->artisan('app:eainoonar-stock')->expectsOutputToContain('Preview only')->assertSuccessful();
    expect(DB::table('inventory_imports')->count())->toBe(0);
    Tenant::factory()->create();
    $this->artisan('app:eainoonar-stock --reset --yes')->expectsOutputToContain('Select one shop account')->assertFailed();
    expect(DB::table('inventory_imports')->count())->toBe(0);
});

test('brand categories can be edited and must belong to the same shop account', function () {
    $this->actingAs($this->admin);
    $category = Category::create(['name' => 'Belle']);
    $otherCategory = Tenancy::runAs(Tenant::factory()->create()->id, fn () => Category::create(['name' => 'Other']));
    $owner = Owner::create(['name' => 'Shop']);
    $form = Livewire::test(ItemForm::class)->set('name', 'Box')->set('code', 'BOX')->set('owner_id_form', $owner->id)
        ->set('category_id', $otherCategory->id)->call('save')->assertHasErrors('category_id');
    expect(Item::count())->toBe(0);
    $form->set('category_id', $category->id)->call('save')->assertHasNoErrors();
    $item = Item::firstOrFail();
    expect($item->category_id)->toBe($category->id)->and($item->unitPrices()->count())->toBe(2);
    Livewire::test(ItemForm::class, ['item' => $item->id])->assertSet('category_id', $category->id)
        ->set('stockUnits.Dz.retail', 400)->set('stockUnits.Dz.cost', 200)->call('save')->assertHasNoErrors();
    expect((float) $item->unitPrices()->whereHas('unit', fn ($q) => $q->where('name', 'Dz'))->value('price'))->toBe(400.0);
});

test('the production reset command completes and brings the application back online', function () {
    $this->artisan('app:eainoonar-stock --reset --yes')->expectsOutputToContain('Imported 242 items and 52 categories')->assertSuccessful();
    expect(app()->isDownForMaintenance())->toBeFalse()
        ->and(DB::table('items')->where('tenant_id', $this->tenant->id)->count())->toBe(242)
        ->and(EainoonarStock::imported($this->tenant->id))->toBeTrue();
    $this->artisan('app:eainoonar-stock --reset --yes')->expectsOutputToContain('already imported')->assertSuccessful();
});

test('the unit rename retains the physical unit IDs and their stock', function () {
    $unit = Tenancy::runAs($this->tenant->id, fn () => Unit::create(['name' => 'Dozen']));
    $migration = require database_path('migrations/2026_12_05_000001_add_item_suppliers_and_inventory_imports.php');
    $migration->up();
    expect($unit->fresh()->name)->toBe('Dz')->and($unit->fresh()->id)->toBe($unit->id);
});

test('the category migration resets a previous PDF import exactly once and leaves other accounts alone', function () {
    $oldCategory = Tenancy::runAs($this->tenant->id, fn () => Category::create(['name' => 'General']));
    $oldItem = Tenancy::runAs($this->tenant->id, fn () => Item::create(['name' => 'Old import', 'code' => 'OLD', 'input_date' => now(),
        'quantity' => 3, 'left_stock' => 3, 'each_price' => 500, 'total_cost_price' => 1500, 'category_id' => $oldCategory->id]));
    $legacyId = DB::table('suppliers')->insertGetId(['tenant_id' => $this->tenant->id, 'name' => 'Old brand']);
    $oldItem->forceFill(['supplier_id' => $legacyId])->save();
    DB::table('inventory_imports')->insert(['tenant_id' => $this->tenant->id, 'source_key' => 'eainoonar-stock-2026-11-21',
        'source_sha256' => str_repeat('0', 64), 'backup_path' => 'previous.json.gz', 'imported_at' => now()]);
    $other = Tenant::factory()->create();
    $otherItem = Tenancy::runAs($other->id, fn () => Item::create(['name' => 'Other account', 'code' => 'OTHER', 'input_date' => now(),
        'quantity' => 9, 'left_stock' => 9, 'each_price' => 10, 'total_cost_price' => 90]));
    $migration = require database_path('migrations/2026_12_05_000002_reimport_eainoonar_brand_categories.php');
    $migration->up();
    $this->actingAs($this->admin);
    expect(Item::count())->toBe(242)->and(Category::count())->toBe(52)->and(Item::find($oldItem->id))->toBeNull()
        ->and(Item::where('code', 'Ble00013')->firstOrFail()->category->name)->toBe('Belle')
        ->and(DB::table('suppliers')->where('tenant_id', $this->tenant->id)->count())->toBe(0)
        ->and(EainoonarStock::imported($this->tenant->id))->toBeTrue()
        ->and(Tenancy::runAs($other->id, fn () => Item::findOrFail($otherItem->id)->left_stock))->toBe(9);
    Buyer::create(['name' => 'After category import']);
    $migration->up();
    expect(Buyer::count())->toBe(1);
    $path = DB::table('inventory_imports')->where('tenant_id', $this->tenant->id)->where('source_key', EainoonarStock::SOURCE_KEY)->value('backup_path');
    $backup = json_decode(gzdecode(Storage::disk('local')->get($path)), true, 512, JSON_THROW_ON_ERROR);
    expect($backup['tables']['items'][0]['supplier_id'])->toBe($legacyId);
});

test('removed purchase and log screens have no routes menus or permissions while receivables remain', function () {
    $this->actingAs($this->admin);
    foreach (['suppliers', 'purchases', 'purchases/create', 'payables', 'invoice-logs'] as $path) {
        $this->get('/'.$path)->assertNotFound();
    }
    expect(collect(\App\Support\Menu::visibleItems())->pluck('route')->all())->not->toContain('suppliers.index', 'purchases.index', 'payables.index', 'invoice-logs')
        ->toContain('receivables.index')
        ->and(array_keys(\App\Support\Permissions::pages()))->not->toContain('suppliers', 'purchases', 'payables', 'invoice_logs');
    $this->get(route('receivables.index'))->assertOk();
});
