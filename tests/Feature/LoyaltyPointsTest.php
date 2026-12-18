<?php

use App\Livewire\Buyers;
use App\Livewire\InvoiceCreate;
use App\Livewire\InvoiceList;
use App\Models\Buyer;
use App\Models\BuyerPointLog;
use App\Models\Invoice;
use App\Models\Item;
use App\Models\Role;
use App\Models\Setting;
use App\Models\Shop;
use App\Models\Tenant;
use App\Models\Township;
use App\Models\Unit;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->withoutVite();
    Role::firstOrCreate(['name' => 'admin']);
    $this->user = User::factory()->create(['tenant_id' => Tenant::factory()->create()->id]);
    $this->actingAs($this->user);
    Setting::firstOrCreate([])->update(['loyalty_points_enabled' => true]);

    $this->unit = Unit::create(['name' => 'ထည်']);
    $this->item = Item::create([
        'name' => 'Pajama Set', 'code' => 'PJ-1', 'input_date' => now(), 'quantity' => 20,
        'each_price' => 10000, 'total_cost_price' => 200000, 'left_stock' => 20,
    ]);
    $this->item->units()->attach($this->unit->id, ['price' => 24000, 'tenant_id' => $this->user->tenant_id]);
    $this->shop = Shop::create(['name' => 'Main', 'phone' => '09', 'address' => 'Yangon']);
    $this->township = Township::create(['name' => 'Kamaryut']);
    $this->buyer = Buyer::create(['name' => 'Wilson', 'phone' => '0986946849', 'points' => 30]);
});

function sellTo(string $phone, int $earned, int $used, int $qty = 2)
{
    return Livewire::test(InvoiceCreate::class)->set('walk_in', false)
        ->set('buyer_name', 'Wilson')
        ->set('buyer_phone', $phone)
        ->set('shop_id', test()->shop->id)
        ->set('township_id', test()->township->id)
        ->call('selectItem', 0, test()->item->id)
        ->call('selectItemUnit', 0, test()->unit->id)
        ->set('invoiceItems.0.quantity', $qty)
        ->set('points_earned', $earned)
        ->set('points_used', $used)
        ->call('save');
}

test('an existing customer earns and uses points on an invoice, and it is logged', function () {
    sellTo('0986946849', 48, 20)->assertHasNoErrors();

    $invoice = Invoice::latest('id')->first();
    expect($this->buyer->fresh()->points)->toBe(58)
        ->and($invoice->buyer_id)->toBe($this->buyer->id)
        ->and($invoice->points_earned)->toBe(48)
        ->and($invoice->points_used)->toBe(20)
        ->and(BuyerPointLog::where('invoice_id', $invoice->id)->orderBy('id')->pluck('change')->all())->toBe([-20, 48]);
});

test('typing the phone shows the balance and the suggested points', function () {
    Setting::firstOrCreate([])->update(['points_per_amount' => 1000]);

    Livewire::test(InvoiceCreate::class)->set('walk_in', false)
        ->set('buyer_phone', '0986946849')
        ->assertSet('buyer_id', $this->buyer->id)
        ->assertSet('buyer_points', 30)
        ->call('selectItem', 0, $this->item->id)
        ->call('selectItemUnit', 0, $this->unit->id)
        ->set('invoiceItems.0.quantity', 2)
        ->assertSet('points_earned', 48); // 48,000 Ks / 1,000
});

test('a customer cannot use more points than they have', function () {
    Livewire::test(InvoiceCreate::class)->set('walk_in', false)
        ->set('buyer_phone', '0986946849')
        ->set('points_used', 500)
        ->assertSet('points_used', 30);
});

test('deleting an invoice gives the points back', function () {
    sellTo('0986946849', 48, 20);
    $invoice = Invoice::latest('id')->first();

    Livewire::test(InvoiceList::class)->set('invoiceIdToDelete', $invoice->id)->call('deleteInvoiceConfirmed');

    expect($this->buyer->fresh()->points)->toBe(30)
        ->and(BuyerPointLog::where('type', 'reverse')->value('change'))->toBe(-28)
        ->and(BuyerPointLog::where('type', 'reverse')->value('invoice_number'))->toBe($invoice->invoice_number);
});

test('points can be added or taken off by hand with a reason', function () {
    Livewire::test(Buyers::class)
        ->call('openPoints', $this->buyer->id)
        ->set('pointsChange', -10)->set('pointsNote', 'Gift exchanged')
        ->call('adjustPoints')->assertHasNoErrors()
        ->set('pointsChange', -100)->set('pointsNote', 'Too many')
        ->call('adjustPoints')->assertHasErrors('pointsChange');

    expect($this->buyer->fresh()->points)->toBe(20)
        ->and(BuyerPointLog::where('type', 'adjust')->first()->note)->toBe('Gift exchanged');
});
