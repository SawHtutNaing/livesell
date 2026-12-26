<?php

use App\Livewire\{InvoiceCreate, ItemForm, Items, Owners, Settings, Shops};
use App\Models\{Category, Invoice, Item, Owner, Role, Setting, Shop, Tenant, User};
use App\Support\{DefaultRecords, Menu, Permissions, Tenancy};
use Livewire\Livewire;

beforeEach(function () {
    $this->withoutVite();
    Role::firstOrCreate(['name' => 'admin']);
    $this->tenant = Tenant::factory()->create();
    $this->admin = User::factory()->create(['tenant_id' => $this->tenant->id]);
    $this->actingAs($this->admin);
    $this->category = Category::create(['name' => 'Brand']);
    $this->owner = Owner::create(['name' => 'Default Owner']);
    $this->shop = Shop::create(['name' => 'Default Shop']);
    $this->item = Item::create(['name' => 'Book', 'code' => 'BOOK', 'barcode' => '12345678',
        'input_date' => now(), 'category_id' => $this->category->id, 'owner_id' => $this->owner->id,
        'quantity' => 4, 'left_stock' => 4, 'each_price' => 100, 'total_cost_price' => 400]);
});

test('item list create and edit are separate pages with the existing item loaded', function () {
    $this->get('/items')->assertOk()->assertSee('href="'.route('items.create').'"', false)
        ->assertSee('href="'.route('items.edit', $this->item).'"', false)
        ->assertDontSee('wire:submit.prevent="save"', false)->assertDontSee('id="name"', false);
    $this->get('/items/create')->assertOk()->assertSee('wire:submit.prevent="save"', false)
        ->assertDontSee('data-items-pagination', false);
    $this->get(route('items.edit', $this->item))->assertOk()->assertSee('Edit Item');

    Livewire::test(ItemForm::class, ['item' => $this->item])->assertSet('name', 'Book')
        ->set('name', 'Updated Book')->set('stockUnits.Pcs.retail', 650)->set('stockUnits.Dz.retail', 6000)
        ->call('save')->assertHasNoErrors()->assertRedirect(route('items'));
    expect($this->item->fresh()->name)->toBe('Updated Book')
        ->and((float) $this->item->unitPrices()->whereHas('unit', fn ($q) => $q->where('name', 'Dz'))->value('price'))->toBe(6000.0);
});

test('item create uses the default owner and redirects to the list with independent stock', function () {
    Livewire::test(ItemForm::class)->assertSet('owner_id_form', $this->owner->id)
        ->set('name', 'Pen')->set('code', 'PEN')->set('category_id', $this->category->id)
        ->set('stockUnits.Pcs.stock', 3)->set('stockUnits.Dz.stock', 7)
        ->call('save')->assertHasNoErrors()->assertRedirect(route('items'));
    $item = Item::where('code', 'PEN')->firstOrFail();
    expect($item->owner_id)->toBe($this->owner->id)
        ->and($item->unitPrices()->whereHas('unit', fn ($q) => $q->where('name', 'Pcs'))->value('left_stock'))->toBe(3)
        ->and($item->unitPrices()->whereHas('unit', fn ($q) => $q->where('name', 'Dz'))->value('left_stock'))->toBe(7);
});

test('the edit route and mutations enforce tenant scope and item permissions', function () {
    $otherTenant = Tenant::factory()->create();
    $foreign = Tenancy::runAs($otherTenant->id, fn () => Item::create(['name' => 'Private Item', 'code' => 'PRIVATE',
        'input_date' => now(), 'quantity' => 1, 'left_stock' => 1, 'each_price' => 0, 'total_cost_price' => 0]));
    $this->get(route('items.edit', $foreign))->assertNotFound();
    $staff = User::factory()->create(['tenant_id' => $this->tenant->id, 'role_id' => Role::firstOrCreate(['name' => 'staff'])->id]);
    $this->actingAs($staff);
    $this->get('/items/create')->assertForbidden();
    $this->get(route('items.edit', $this->item))->assertForbidden();
});

test('barcode tools are off by default while barcode entry and invoice scanning remain', function () {
    $this->get('/items')->assertOk()->assertDontSee('Print barcode stickers')->assertDontSee('Make missing barcodes')
        ->assertDontSee('>Sticker<', false)->assertDontSee('href="'.route('labels.index').'"', false);
    $this->get('/items/create')->assertOk()->assertSee('id="barcode"', false)->assertDontSee('wire:click="generateBarcode"', false);
    $this->get('/labels')->assertForbidden();
    Livewire::test(ItemForm::class)->call('generateBarcode')->assertForbidden();
    Livewire::test(Items::class)->call('generateMissingBarcodesConfirmed')->assertForbidden();
    Livewire::test(InvoiceCreate::class)->set('scanCode', '12345678')->call('scan')
        ->assertSet('invoiceItems.0.item_id', $this->item->id)->assertSet('invoiceItems.0.unit_id', null);
});

test('settings can turn barcode tools on and off for one account', function () {
    Livewire::test(Settings::class)->set('barcode_tools_enabled', true)->call('save')->assertHasNoErrors();
    expect(Setting::barcodeToolsEnabled())->toBeTrue();
    $this->get('/items')->assertOk()->assertSee('Print barcode stickers')->assertSee('Make missing barcodes');
    $this->get('/labels')->assertOk();
    expect(collect(Menu::visibleItems())->pluck('route')->all())->toContain('labels.index');

    $other = User::factory()->create(['tenant_id' => Tenant::factory()->create()->id]);
    $this->actingAs($other);
    expect(Setting::barcodeToolsEnabled())->toBeFalse();
    $this->get('/labels')->assertForbidden();
    $this->actingAs($this->admin);
    Livewire::test(Settings::class)->set('barcode_tools_enabled', false)->call('save')->assertHasNoErrors();
    expect(collect(Menu::visibleItems())->pluck('route')->all())->not->toContain('labels.index');
});

test('shop and owner pages edit only the first record and cannot add or delete defaults', function () {
    $laterShop = Shop::create(['name' => 'Historical Shop']);
    $laterOwner = Owner::create(['name' => 'Historical Owner']);
    $this->get('/shops')->assertOk()->assertDontSee('Create Shop')->assertDontSee('Historical Shop');
    $this->get('/owners')->assertOk()->assertDontSee('Create Owner')->assertDontSee('Historical Owner');
    Livewire::test(Shops::class)->assertSet('shop_id', $this->shop->id)->set('name', 'Renamed Shop')->call('store')->assertHasNoErrors();
    Livewire::test(Owners::class)->assertSet('owner_id', $this->owner->id)->set('name', 'Renamed Owner')->call('store')->assertHasNoErrors();
    expect($this->shop->fresh()->name)->toBe('Renamed Shop')->and($this->owner->fresh()->name)->toBe('Renamed Owner')
        ->and($laterShop->fresh()->name)->toBe('Historical Shop')->and($laterOwner->fresh()->name)->toBe('Historical Owner')
        ->and(Shop::count())->toBe(2)->and(Owner::count())->toBe(2)
        ->and(method_exists(Shops::class, 'create'))->toBeFalse()->and(method_exists(Owners::class, 'delete'))->toBeFalse();
});

test('new invoices use the first shop and need no township', function () {
    $later = Shop::create(['name' => 'Historical Shop']);
    $form = Livewire::test(InvoiceCreate::class)->assertSet('shop_id', $this->shop->id)
        ->assertDontSee('id="township_id"', false)->assertSee('readonly', false)
        ->set('buyer_name', 'Customer')->set('buyer_phone', '0999')
        ->call('selectItem', 0, $this->item->id)
        ->call('selectItemUnit', 0, $this->item->unitPrices()->whereHas('unit', fn ($q) => $q->where('name', 'Pcs'))->value('unit_id'));
    $form->set('shop_id', $later->id)->call('save')->assertHasErrors('shop_id');
    $form->set('shop_id', $this->shop->id)->call('save')->assertHasNoErrors();
    expect(Invoice::firstOrFail()->shop_id)->toBe($this->shop->id)->and(Invoice::firstOrFail()->township_id)->toBeNull();
});

test('empty accounts get one stable default shop and owner', function () {
    $other = User::factory()->create(['tenant_id' => Tenant::factory()->create(['name' => 'New Account'])->id]);
    $this->actingAs($other);
    Livewire::test(InvoiceCreate::class)->assertSet('shop_id', DefaultRecords::shop()->id);
    Livewire::test(ItemForm::class)->assertSet('owner_id_form', DefaultRecords::owner()->id);
    Livewire::test(Shops::class);
    Livewire::test(Owners::class);
    expect(Shop::count())->toBe(1)->and(Owner::count())->toBe(1)->and(DefaultRecords::shop()->name)->toBe('New Account');
});

test('admin backup downloads only this accounts database rows and changes no data', function () {
    Setting::firstOrCreate([])->update(['shop_name_title_one' => 'Own Settings']);
    $foreignTenant = Tenant::factory()->create();
    Tenancy::runAs($foreignTenant->id, fn () => Item::create(['name' => 'Other Account Secret', 'code' => 'SECRET',
        'input_date' => now(), 'quantity' => 9, 'left_stock' => 9, 'each_price' => 0, 'total_cost_price' => 0]));
    $foreignUser = User::factory()->create(['tenant_id' => $foreignTenant->id]);
    $response = $this->post(route('database.backup'))->assertOk()->assertHeader('content-type', 'application/gzip');
    $path = $response->baseResponse->getFile()->getPathname();
    try {
        $json = gzdecode(file_get_contents($path));
        $backup = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        expect($backup['format'])->toBe('eainoonar-account-backup')->and($backup['tenant_id'])->toBe($this->tenant->id)
            ->and(array_column($backup['tables']['items'], 'id'))->toBe([$this->item->id])
            ->and($backup['tables']['item_unit'])->toHaveCount(2)
            ->and(array_column($backup['tables']['users'], 'id'))->toBe([$this->admin->id])
            ->and(array_column($backup['tables']['tenants'], 'id'))->toBe([$this->tenant->id])
            ->and($json)->not->toContain('Other Account Secret', $foreignUser->email)
            ->and(Item::count())->toBe(1)->and($this->item->fresh()->left_stock)->toBe(4)
            ->and(fileperms($path) & 0777)->toBe(0600);
    } finally { @unlink($path); }
    $this->get('/dashboard')->assertOk()->assertSee('Download data backup');
});

test('backup is admin only and bulk reset and township routes are gone', function () {
    $this->post('/database/reset')->assertNotFound();
    $this->get('/townships')->assertNotFound();
    $this->get('/reports/townships')->assertNotFound();
    expect(array_keys(Permissions::pages()))->not->toContain('townships', 'township_report');
    $staff = User::factory()->create(['tenant_id' => $this->tenant->id, 'role_id' => Role::firstOrCreate(['name' => 'staff'])->id]);
    $this->actingAs($staff);
    $this->post('/database/backup')->assertForbidden();
    $this->get('/dashboard')->assertOk()->assertDontSee('Download data backup')->assertDontSee('Reset Shop Data');
});

test('item forms create, reload and clear special prices independently', function () {
    Livewire::test(ItemForm::class)->assertSee('stockUnits.Dz.special', false)->assertSee('stockUnits.Pcs.special', false)
        ->set('name', 'Pen')->set('code', 'PEN')->set('category_id', $this->category->id)
        ->set('stockUnits.Pcs.special', -1)->call('save')->assertHasErrors('stockUnits.Pcs.special')
        ->set('stockUnits.Pcs.special', 120.50)->set('stockUnits.Dz.special', 1250)->call('save')->assertHasNoErrors();
    $item = Item::where('code', 'PEN')->firstOrFail();
    Livewire::test(ItemForm::class, ['item' => $item])->assertSet('stockUnits.Pcs.special', '120.50')
        ->assertSet('stockUnits.Dz.special', '1250.00')->set('stockUnits.Pcs.special', '')->call('save')->assertHasNoErrors();
    Livewire::test(ItemForm::class, ['item' => $item->fresh()])->assertSet('stockUnits.Pcs.special', '')
        ->assertSet('stockUnits.Dz.special', '1250.00');
});
