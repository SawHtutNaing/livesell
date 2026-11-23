<?php

use App\Livewire\Items;
use App\Livewire\Labels;
use App\Models\Item;
use App\Models\Role;
use App\Models\Setting;
use App\Models\Supplier;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\User;
use App\Support\Barcodes;
use App\Support\Purchasing;
use Livewire\Livewire;

beforeEach(function () {
    $this->withoutVite();
    Role::firstOrCreate(['name' => 'admin']);
    $this->user = User::factory()->create(['tenant_id' => Tenant::factory()->create()->id]);
    $this->actingAs($this->user);

    $piece = Unit::firstOrCreate(['name' => 'Pcs']);
    $dozen = Unit::firstOrCreate(['name' => 'Dozen']);
    $this->item = Item::create([
        'name' => 'Cotton Tee', 'code' => 'CT-1', 'input_date' => now(), 'quantity' => 5,
        'each_price' => 3000, 'total_cost_price' => 15000, 'left_stock' => 5,
    ]);
    $this->item->unitPrices()->where('unit_id', $dozen->id)->update(['price' => 50000, 'tenant_id' => $this->user->tenant_id]);
    $this->item->unitPrices()->where('unit_id', $piece->id)->update(['price' => 5000, 'tenant_id' => $this->user->tenant_id]);
});

test('generated barcodes are valid in-store EAN-13 numbers and never repeat', function () {
    $code = Barcodes::generate($this->item);
    expect($code)->toStartWith('2')->toHaveLength(13)
        ->and(Barcodes::isEan13($code))->toBeTrue()
        ->and(Barcodes::isEan13('2000000000011'))->toBeFalse();

    // Someone already uses that number: another one is picked
    Item::create(['name' => 'X', 'code' => 'X', 'barcode' => $code, 'input_date' => now(), 'quantity' => 1,
        'each_price' => 1, 'total_cost_price' => 1, 'left_stock' => 1]);
    $other = Barcodes::generate($this->item);
    expect($other)->not->toBe($code)->and(Barcodes::isEan13($other))->toBeTrue();
});

test('items without a barcode can get one, one at a time or all together', function () {
    Livewire::test(Items::class)->call('edit', $this->item->id)->call('generateBarcode')
        ->assertSet('barcode', fn ($b) => Barcodes::isEan13($b));

    Item::create(['name' => 'Has one', 'code' => 'H', 'barcode' => '8850001112223', 'input_date' => now(), 'quantity' => 1,
        'each_price' => 1, 'total_cost_price' => 1, 'left_stock' => 1]);

    Livewire::test(Items::class)->call('generateMissingBarcodesConfirmed');
    expect(Barcodes::isEan13($this->item->fresh()->barcode))->toBeTrue()
        ->and(Item::where('code', 'H')->value('barcode'))->toBe('8850001112223');
});

test('stickers use the price of one piece and the saved settings', function () {
    $this->item->update(['barcode' => '8850001112223']);

    $page = Livewire::test(Labels::class)
        ->call('pick', $this->item->id)
        ->set('lines.0.qty', 3)
        ->set('format', 'a4_40')
        ->set('fields.price', false);

    $sheet = $page->instance()->sheet();
    expect($sheet['cols'])->toBe(4)->and($sheet['rows'])->toBe(10)
        ->and($sheet['labels'][0])->toMatchArray(['barcode' => '8850001112223', 'price' => 5000.0, 'qty' => 3])
        ->and($sheet['fields']['price'])->toBeFalse();

    $saved = Setting::first()->labelSettings();
    expect($saved['format'])->toBe('a4_40')->and($saved['fields']['price'])->toBeFalse();
});

test('items without a barcode are left off until one is made', function () {
    $page = Livewire::test(Labels::class, [])->call('pick', $this->item->id)
        ->assertViewHas('missing', 1)
        ->assertViewHas('total', 0);

    $page->call('generateMissing')->assertViewHas('missing', 0)->assertViewHas('total', 1);
    expect(Barcodes::isEan13($this->item->fresh()->barcode))->toBeTrue();
});

test('a purchase opens with one sticker per piece bought', function () {
    $supplier = Supplier::create(['name' => 'Mandalay Textiles']);
    $purchase = Purchasing::create(
        ['supplier_id' => $supplier->id, 'purchase_date' => now()->toDateString(), 'due_date' => null, 'note' => null],
        [['item_id' => $this->item->id, 'unit_id' => $this->item->unitPrices()->whereHas('unit', fn ($q) => $q->where('name', 'Pcs'))->value('unit_id'), 'quantity' => 24, 'unit_cost' => 3000]],
        0, null,
    );

    $this->get(route('labels.index', ['purchase' => $purchase->id]))
        ->assertOk()->assertSee('Cotton Tee')->assertSee('Barcode Stickers');

    Livewire::withQueryParams(['purchase' => $purchase->id])->test(Labels::class)
        ->assertSet('lines.0.qty', 24);
});

test('scanning adds an item, scanning again adds one more sticker', function () {
    $this->item->update(['barcode' => '8850001112223']);

    Livewire::test(Labels::class)
        ->set('scanCode', '8850001112223')->call('scan')
        ->set('scanCode', '8850001112223')->call('scan')
        ->assertSet('lines.0.qty', 2)
        ->set('scanCode', 'nope')->call('scan')->assertHasErrors('scanCode');
});
