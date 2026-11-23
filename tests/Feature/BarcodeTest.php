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

    $this->piece = Unit::firstOrCreate(['name' => 'Pcs']);
    $this->dozen = Unit::firstOrCreate(['name' => 'Dozen']);
    $this->item = Item::create([
        'name' => 'Pajama Set', 'code' => 'PJ-1', 'barcode' => '8850001112223', 'input_date' => now(), 'quantity' => 3,
        'each_price' => 10000, 'total_cost_price' => 30000, 'left_stock' => 3,
    ]);
    $this->item->unitPrices()->where('unit_id', $this->dozen->id)->update(['price' => 250000, 'tenant_id' => $this->user->tenant_id]);
    $this->item->unitPrices()->where('unit_id', $this->piece->id)->update(['price' => 25000, 'tenant_id' => $this->user->tenant_id]);
});

test('scanning identifies an item before the employee chooses a unit', function () {
    Livewire::test(InvoiceCreate::class)->set('scanCode', '8850001112223')->call('scan')
        ->assertSet('invoiceItems.0.item_id', $this->item->id)->assertSet('invoiceItems.0.unit_id', null)
        ->call('selectItemUnit', 0, $this->piece->id)->assertSet('invoiceItems.0.price', 25000.0)
        ->set('scanCode', 'PJ-1')->call('scan')->assertCount('invoiceItems', 2);
});

test('an unknown barcode is reported', function () {
    Livewire::test(InvoiceCreate::class)->set('scanCode', '000')->call('scan')->assertHasErrors('scanCode');
});

test('a barcode is unique inside one shop', function () {
    Livewire::test(\App\Livewire\Items::class)
        ->set('name', 'Other')->set('code', 'X-1')->set('barcode', '8850001112223')
        ->call('save')
        ->assertHasErrors('barcode');
});
