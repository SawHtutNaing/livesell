<?php

use App\Livewire\InvoiceCreate;
use App\Livewire\InvoiceEdit;
use App\Models\Invoice;
use App\Models\Item;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->withoutVite();
    Role::firstOrCreate(['name' => 'admin']);
    $this->user = User::factory()->create(['tenant_id' => Tenant::factory()->create()->id]);
    $this->actingAs($this->user);

    $this->piece = Unit::create(['name' => 'ထည်']);
    $this->dozen = Unit::create(['name' => 'ဒါဇင်']);
    $this->item = Item::create([
        'name' => 'Pajama Set', 'code' => 'PJ-1', 'barcode' => '8850001112223', 'input_date' => now(), 'quantity' => 3,
        'each_price' => 10000, 'total_cost_price' => 30000, 'left_stock' => 3,
    ]);
    $this->item->units()->attach($this->dozen->id, ['price' => 250000, 'tenant_id' => $this->user->tenant_id]);
    $this->item->units()->attach($this->piece->id, ['price' => 25000, 'tenant_id' => $this->user->tenant_id]);
});

test('scanning adds the item and scanning again keeps its manually entered price', function () {
    Livewire::test(InvoiceCreate::class)
        ->set('scanCode', '8850001112223')->call('scan')
        ->assertSet('invoiceItems.0.item_id', $this->item->id)
        ->assertSet('invoiceItems.0.unit_id', $this->piece->id)
        ->assertSet('invoiceItems.0.quantity', 1)
        ->assertSet('invoiceItems.0.price', 25000.0)
        ->set('invoiceItems.0.price', 25000)
        ->set('scanCode', 'PJ-1')->call('scan') // the shop code works too
        ->assertSet('invoiceItems.0.quantity', 2)
        ->assertCount('invoiceItems', 1)
        ->assertSet('net_total', 50000.0)
        ->assertSet('scanCode', '');
});

test('scanning an unknown code or more than the stock shows an error', function () {
    Livewire::test(InvoiceCreate::class)
        ->set('scanCode', '000')->call('scan')->assertHasErrors('scanCode')
        ->set('scanCode', 'PJ-1')->call('scan')
        ->set('scanCode', 'PJ-1')->call('scan')
        ->set('scanCode', 'PJ-1')->call('scan')
        ->set('scanCode', 'PJ-1')->call('scan')
        ->assertHasErrors('scanCode')
        ->assertSet('invoiceItems.0.quantity', 3);
});

test('a barcode is unique inside one shop', function () {
    Livewire::test(\App\Livewire\Items::class)
        ->set('name', 'Other')->set('code', 'X-1')->set('barcode', '8850001112223')
        ->set('quantity', 1)->set('each_price', 1)
        ->call('save')
        ->assertHasErrors('barcode');
});

test('the camera control is present on both sale forms without native barcode detector gating', function () {
    $create = Livewire::test(InvoiceCreate::class)
        ->assertSee('barcodeCamera(', false)->assertSee('Camera')
        ->assertSee('x-teleport="body"', false)->assertDontSee('BarcodeDetector');
    $create->set('scanCode', 'PJ-1')->call('scan')->set('invoiceItems.0.price', 25000)
        ->call('save')->assertHasNoErrors();
    Livewire::test(InvoiceEdit::class, ['invoice' => Invoice::firstOrFail()])
        ->assertSee('barcodeCamera(', false)->assertSee('Camera')
        ->assertSee('x-teleport="body"', false)->assertDontSee('BarcodeDetector');
});

test('scanning while editing counts stock already reserved by the sale and keeps its price', function () {
    Livewire::test(InvoiceCreate::class)->set('scanCode', 'PJ-1')->call('scan')
        ->set('invoiceItems.0.quantity', 2)->set('invoiceItems.0.price', 23000)
        ->call('save')->assertHasNoErrors();
    $sale = Invoice::firstOrFail();
    expect($this->item->fresh()->left_stock)->toBe(1);
    Livewire::test(InvoiceEdit::class, ['invoice' => $sale])
        ->set('scanCode', '8850001112223')->call('scan')
        ->assertDispatched('scanned')->assertCount('invoiceItems', 1)
        ->assertSet('invoiceItems.0.quantity', 3)->assertSet('invoiceItems.0.price', 23000.0)
        ->set('scanCode', 'PJ-1')->call('scan')->assertHasErrors('scanCode')
        ->assertSet('invoiceItems.0.quantity', 3)
        ->call('save')->assertHasNoErrors();
    expect($this->item->fresh()->left_stock)->toBe(0)
        ->and((float) $sale->fresh()->net_total)->toBe(69000.0);
});

test('editing scans add new items but cannot scan another shops items', function () {
    Livewire::test(InvoiceCreate::class)->set('scanCode', 'PJ-1')->call('scan')
        ->set('invoiceItems.0.price', 23000)->call('save')->assertHasNoErrors();
    $sale = Invoice::firstOrFail();
    $service = Item::create(['name' => 'Repair', 'code' => 'SVC-1', 'barcode' => 'SERVICE',
        'is_service' => true, 'input_date' => now(), 'quantity' => 0, 'left_stock' => 0,
        'each_price' => 0, 'total_cost_price' => 0]);
    $service->units()->attach($this->piece->id, ['price' => 5000, 'tenant_id' => $this->user->tenant_id]);
    $other = Tenant::factory()->create();
    \App\Support\Tenancy::runAs($other->id, fn () => Item::create(['name' => 'Secret', 'code' => 'OTHER',
        'input_date' => now(), 'quantity' => 10, 'left_stock' => 10, 'each_price' => 1000, 'total_cost_price' => 10000]));
    Livewire::test(InvoiceEdit::class, ['invoice' => $sale])
        ->set('scanCode', 'OTHER')->call('scan')->assertHasErrors('scanCode')
        ->assertCount('invoiceItems', 1)
        ->set('scanCode', 'SERVICE')->call('scan')->assertHasNoErrors('scanCode')
        ->assertSet('invoiceItems.1.item_id', $service->id)->assertSet('invoiceItems.1.price', 5000.0)
        ->call('save')->assertHasNoErrors();
    expect($sale->fresh()->items()->count())->toBe(2);
});
