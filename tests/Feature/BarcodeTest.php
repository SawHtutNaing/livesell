<?php

use App\Livewire\InvoiceCreate;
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

    $this->piece = Unit::create(['name' => 'ထည်', 'count' => 1]);
    $this->dozen = Unit::create(['name' => 'ဒါဇင်', 'count' => 12]);
    $this->item = Item::create([
        'name' => 'Pajama Set', 'code' => 'PJ-1', 'barcode' => '8850001112223', 'input_date' => now(), 'quantity' => 3,
        'each_price' => 10000, 'total_cost_price' => 30000, 'left_stock' => 3,
    ]);
    $this->item->units()->attach($this->dozen->id, ['price' => 250000, 'tenant_id' => $this->user->tenant_id]);
    $this->item->units()->attach($this->piece->id, ['price' => 25000, 'tenant_id' => $this->user->tenant_id]);
});

test('scanning adds the item in its smallest unit, and scanning again adds one more', function () {
    Livewire::test(InvoiceCreate::class)
        ->set('scanCode', '8850001112223')->call('scan')
        ->assertSet('invoiceItems.0.item_id', $this->item->id)
        ->assertSet('invoiceItems.0.unit_id', $this->piece->id)
        ->assertSet('invoiceItems.0.quantity', 1)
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
