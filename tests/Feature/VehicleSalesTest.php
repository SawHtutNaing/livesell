<?php

use App\Livewire\Buyers;
use App\Livewire\InvoiceCreate;
use App\Livewire\InvoiceEdit;
use App\Livewire\InvoiceList;
use App\Livewire\PaymentTypes;
use App\Livewire\Settings;
use App\Models\Buyer;
use App\Models\BuyerPointLog;
use App\Models\Invoice;
use App\Models\InvoicePayment;
use App\Models\Item;
use App\Models\PaymentType;
use App\Models\Role;
use App\Models\Setting;
use App\Models\Shop;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\User;
use App\Support\LoyaltyPoints;
use App\Support\Tenancy;
use Livewire\Livewire;

beforeEach(function () {
    $this->withoutVite();
    Role::firstOrCreate(['name' => 'admin']);
    $this->user = User::factory()->create(['tenant_id' => Tenant::factory()->create()->id]);
    $this->actingAs($this->user);
    $this->unit = Unit::create(['name' => 'Piece']);
    $this->item = Item::create([
        'name' => 'Brake Pad', 'code' => 'BP-01', 'input_date' => now(),
        'quantity' => 20, 'left_stock' => 20, 'each_price' => 600, 'total_cost_price' => 12000,
    ]);
    $this->item->units()->attach($this->unit->id, ['price' => 1000, 'tenant_id' => $this->user->tenant_id]);
    $this->cash = PaymentType::create(['name' => 'Cash']);
    $this->kpay = PaymentType::create(['name' => 'KPay']);
});

function vehicleSaleForm()
{
    return Livewire::test(InvoiceCreate::class)->set('walk_in', false)
        ->call('selectItem', 0, test()->item->id)
        ->set('invoiceItems.0.price', 1000)
        ->set('invoiceItems.0.quantity', 2);
}

test('the default payment switch selects one payment and prefills new sales', function () {
    Livewire::test(PaymentTypes::class)->call('setDefault', $this->kpay->id);
    Livewire::test(PaymentTypes::class)->call('setDefault', $this->cash->id)
        ->call('setDefault', $this->kpay->id);

    expect(PaymentType::where('is_default', true)->pluck('id')->all())->toBe([$this->kpay->id]);

    vehicleSaleForm()->assertSet('payment_type_id', $this->kpay->id)
        ->assertSet('payments.0.payment_type_id', $this->kpay->id)
        ->call('addPayment')->assertSet('payments.1.payment_type_id', $this->kpay->id)
        ->call('removePayment', 1)->call('save')->assertHasNoErrors();

    $sale = Invoice::firstOrFail();
    expect($sale->payment_type_id)->toBe($this->kpay->id)
        ->and($sale->payments()->firstOrFail()->payment_type_id)->toBe($this->kpay->id);
});

test('default payments belong to one shop and cannot be changed by staff', function () {
    $otherTenant = Tenant::factory()->create();
    $otherPayment = Tenancy::runAs($otherTenant->id, fn () => PaymentType::create(['name' => 'Other cash']));
    $otherPayment->forceFill(['is_default' => true])->save();

    Livewire::test(PaymentTypes::class)->call('setDefault', $this->kpay->id);
    expect(fn () => Livewire::test(PaymentTypes::class)->call('setDefault', $otherPayment->id))
        ->toThrow(\Illuminate\Database\Eloquent\ModelNotFoundException::class);
    expect(Tenancy::runAs($otherTenant->id, fn () => $otherPayment->fresh()->is_default))->toBeTrue()
        ->and(PaymentType::defaultId())->toBe($this->kpay->id);

    $staff = User::factory()->create(['tenant_id' => $this->user->tenant_id,
        'role_id' => Role::firstOrCreate(['name' => 'staff'])->id]);
    $this->actingAs($staff);
    Livewire::test(PaymentTypes::class)->call('setDefault', $this->cash->id)->assertForbidden();
    expect(PaymentType::defaultId())->toBe($this->kpay->id);
});

test('new sales default to walk in and discard hidden customer details', function () {
    Livewire::test(InvoiceCreate::class)->assertSet('walk_in', true)
        ->set('buyer_name', 'Hidden name')->set('buyer_phone', '0999999')
        ->call('selectItem', 0, $this->item->id)->call('save')->assertHasNoErrors();
    $sale = Invoice::firstOrFail();
    expect($sale->buyer_name)->toBeNull()->and($sale->buyer_phone)->toBeNull()
        ->and($sale->buyer_id)->toBeNull()->and(Buyer::count())->toBe(0);
});

test('customers can be searched by name or phone and selected into the sale', function () {
    $buyer = Buyer::create(['name' => 'Ko Aung', 'phone' => '091234567', 'address' => 'Yangon']);
    $page = vehicleSaleForm()->set('buyer_name', ' Aung ')
        ->assertSet('buyerSearchField', 'name')->assertSet('buyerSearchResults.0.id', $buyer->id)
        ->assertSee('Ko Aung — 091234567')
        ->call('selectBuyer', $buyer->id)->assertSet('buyerSearchResults', [])
        ->assertSet('buyer_name', 'Ko Aung')->assertSet('buyer_phone', '091234567')
        ->assertSet('buyer_address', 'Yangon')->assertSet('buyer_id', $buyer->id)
        ->call('save')->assertHasNoErrors();
    expect(Invoice::firstOrFail()->buyer_id)->toBe($buyer->id);
    Livewire::test(InvoiceCreate::class)->set('walk_in', false)->set('buyer_phone', '1234')
        ->assertSet('buyerSearchField', 'phone')->assertSet('buyerSearchResults.0.id', $buyer->id);
});

test('customer search supports Myanmar names and clears short or empty searches', function () {
    $buyer = Buyer::create(['name' => 'ကိုအောင်', 'phone' => '0922222']);
    $page = vehicleSaleForm()->set('buyer_name', 'အောင်')->assertSet('buyerSearchResults.0.id', $buyer->id)
        ->set('buyer_name', ' ')->assertSet('buyerSearchResults', [])
        ->set('buyer_phone', '22')->assertSet('buyerSearchResults', [])
        ->set('buyer_name', 'အောင်')->set('walk_in', true)->assertSet('buyerSearchResults', [])
        ->set('buyer_name', 'အောင်')->assertSet('buyerSearchResults', [])
        ->call('selectBuyer', $buyer->id)->assertSet('buyer_id', null);
});

test('customer suggestions are limited and cannot expose another shop customer', function () {
    for ($i = 0; $i < 7; $i++) {
        Buyer::create(['name' => 'Aung '.$i, 'phone' => '091000'.$i]);
    }
    $otherTenant = Tenant::factory()->create();
    $other = Tenancy::runAs($otherTenant->id, fn () => Buyer::create(['name' => 'Secret Aung', 'phone' => '0999999']));
    vehicleSaleForm()->set('buyer_name', 'Aung')->assertCount('buyerSearchResults', 5)
        ->assertDontSee('Secret Aung')->set('buyer_name', 'Secret')->assertSet('buyerSearchResults', [])
        ->call('selectBuyer', $other->id)->assertSet('buyer_name', 'Secret')->assertSet('buyer_id', null);
});

test('walk in sales discard customer details and save nulls without creating a customer', function () {
    vehicleSaleForm()
        ->set('buyer_name', 'Temporary customer')
        ->set('buyer_phone', '091234567')
        ->set('walk_in', true)
        ->assertSet('buyer_name', '')
        ->assertSet('buyer_phone', '')
        ->set('buyer_name', 'Forged hidden name')
        ->set('buyer_phone', '0999999')
        ->set('buyer_address', 'Hidden address')
        ->call('save')->assertHasNoErrors()->assertRedirect(route('invoices.list'));

    $sale = Invoice::firstOrFail();
    expect($sale->buyer_name)->toBeNull()
        ->and($sale->buyer_phone)->toBeNull()
        ->and($sale->buyer_address)->toBeNull()
        ->and($sale->buyer_id)->toBeNull()
        ->and($sale->shop_id)->toBeNull()
        ->and($sale->township_id)->toBeNull()
        ->and($sale->order_status)->toBe('completed')
        ->and((float) $sale->net_total)->toBe(2000.0)
        ->and((float) $sale->paid_amount)->toBe(2000.0)
        ->and(Buyer::count())->toBe(0)
        ->and($this->item->fresh()->left_stock)->toBe(18);
});

test('customer fields can be omitted individually including a phone without a name', function () {
    vehicleSaleForm()->set('buyer_phone', '091234567')->call('save')->assertHasNoErrors();
    $sale = Invoice::firstOrFail();
    expect($sale->buyer_name)->toBeNull()
        ->and($sale->buyer_phone)->toBe('091234567')
        ->and($sale->buyer_address)->toBeNull()
        ->and($sale->buyer->phone)->toBe('091234567');
});

test('invoice receipts use only the current settings for the shop phone and address', function (
    bool $linked, ?string $phone, ?string $address, bool $showPhone, bool $showAddress
) {
    vehicleSaleForm()->set('buyer_phone', '091234567')->set('buyer_address', 'Customer address')
        ->call('save')->assertHasNoErrors();
    $sale = Invoice::firstOrFail();
    if ($linked) {
        $shop = Shop::create(['name' => 'Branch', 'phone' => '099999999', 'address' => 'Branch address']);
        $sale->update(['shop_id' => $shop->id]);
    }

    Livewire::test(Settings::class)->set('this_month_target', 1000)
        ->set('phone_number', $phone)->set('receipt_fields.shop_phone', $showPhone)
        ->set('shop_address', $address)->set('receipt_fields.shop_address', $showAddress)
        ->call('save')->assertHasNoErrors();

    Livewire::test(Settings::class)->assertSet('shop_address', $address)
        ->assertSet('receipt_fields.shop_address', $showAddress);

    Livewire::test(InvoiceList::class)->call('prepareInvoicePrint', $sale->id)
        ->assertDispatched('invoice-data-ready', fn ($event, $payload) =>
            $payload[0]['shop_phone'] === $phone
            && $payload[0]['shop_address'] === $address
            && $payload[0]['show']['shop_phone'] === $showPhone
            && $payload[0]['show']['shop_address'] === $showAddress
            && $payload[0]['buyer_address'] === 'Customer address'
            && $payload[0]['buyer_phone'] === '091234567');
})->with([
    'no linked shop' => [false, '09-222333444', "၈၂ လမ်း\nမန္တလေး", true, true],
    'different shop details' => [true, '09-222333444', 'Main Street', true, true],
    'blank settings do not fall back to the shop' => [true, null, null, true, true],
    'shop phone hidden' => [true, '09-222333444', 'Main Street', false, true],
    'shop address hidden' => [true, '09-222333444', 'Main Street', true, false],
]);

test('the shop address can be cleared without changing the receipt checkbox', function () {
    Setting::firstOrCreate([])->update(['shop_address' => 'Old address']);
    Livewire::test(Settings::class)->set('this_month_target', 1000)
        ->set('shop_address', str_repeat('က', 501))->call('save')->assertHasErrors(['shop_address' => 'max'])
        ->set('shop_address', '   ')->call('save')->assertHasNoErrors();

    Livewire::test(Settings::class)->assertSet('shop_address', null)
        ->assertSet('receipt_fields.shop_address', true);
});

test('a cash and mobile payment are saved separately and sum to the paid amount', function () {
    vehicleSaleForm()
        ->assertCount('payments', 1)
        ->set('payments.0.payment_type_id', $this->cash->id)
        ->set('payments.0.amount', 1200)
        ->call('addPayment')
        ->assertSet('payments.1.amount', 800.0)
        ->assertSet('paid_now', 2000.0)
        ->set('payments.1.payment_type_id', $this->kpay->id)
        ->call('save')->assertHasNoErrors();

    $sale = Invoice::firstOrFail();
    expect($sale->payments()->count())->toBe(2)
        ->and($sale->payments()->pluck('payment_type_id')->all())->toBe([$this->cash->id, $this->kpay->id])
        ->and((float) $sale->payments()->sum('amount'))->toBe(2000.0)
        ->and((float) $sale->paid_amount)->toBe(2000.0)
        ->and($sale->payment_type_id)->toBeNull()
        ->and($sale->balance())->toBe(0.0);

    Livewire::test(InvoiceList::class)
        ->assertSee('Cash (1,200.00) + KPay (800.00)')
        ->call('prepareInvoicePrint', $sale->id)
        ->assertDispatched('invoice-data-ready', fn ($event, $payload) => count($payload[0]['payments']) === 2);
});

test('partial split payments leave the correct customer balance', function () {
    vehicleSaleForm()->set('buyer_name', 'Ko Aung')->set('buyer_phone', '091111')
        ->set('payments.0.amount', 500)->call('addPayment')
        ->set('payments.1.payment_type_id', $this->kpay->id)
        ->set('payments.1.amount', 600)->call('save')->assertHasNoErrors();

    $sale = Invoice::firstOrFail();
    expect((float) $sale->paid_amount)->toBe(1100.0)
        ->and($sale->balance())->toBe(900.0);
});

test('negative and excessive payments cannot save or move stock', function () {
    $page = vehicleSaleForm()->set('payments.0.amount', -1)->call('save')
        ->assertHasErrors('payments.0.amount');
    $page->set('payments.0.amount', 2001)->call('save')->assertHasErrors('paid_now');
    expect(Invoice::count())->toBe(0)
        ->and(InvoicePayment::count())->toBe(0)
        ->and($this->item->fresh()->left_stock)->toBe(20);
});

test('payment types from another shop are rejected', function () {
    $other = Tenant::factory()->create();
    $foreign = Tenancy::runAs($other->id, fn () => PaymentType::create(['name' => 'Foreign Cash']));
    vehicleSaleForm()->set('payments.0.payment_type_id', $foreign->id)
        ->call('save')->assertHasErrors('payments.0.payment_type_id');
    expect(Invoice::count())->toBe(0);
});

test('removing a payment recomputes totals and keeps at least one row', function () {
    vehicleSaleForm()->set('payments.0.amount', 700)->call('addPayment')
        ->assertSet('paid_now', 2000.0)
        ->call('removePayment', 1)->assertSet('paid_now', 700.0)
        ->call('removePayment', 0)->assertCount('payments', 1)
        ->call('payInFull')->assertSet('paid_now', 2000.0);
});

test('discount and delivery inputs cannot alter the simplified sale total', function () {
    vehicleSaleForm()->set('discount', 1000)->set('delivery_cost', 999)
        ->set('transition_id', 'hidden')->set('order_status', 'pending')
        ->call('save')->assertHasNoErrors();
    $sale = Invoice::firstOrFail();
    expect((float) $sale->discount)->toBe(0.0)
        ->and((float) $sale->delivery_cost)->toBe(0.0)
        ->and((float) $sale->net_total)->toBe(2000.0)
        ->and($sale->transition_id)->toBeNull()
        ->and($sale->order_status)->toBe('completed');
});

test('disabled loyalty cannot earn or spend points even with forged form values', function () {
    Setting::firstOrCreate([])->update(['loyalty_points_enabled' => false, 'points_per_amount' => 100]);
    $buyer = Buyer::create(['name' => 'Ko Aung', 'phone' => '091111', 'points' => 40]);
    vehicleSaleForm()->set('buyer_name', 'Ko Aung')->set('buyer_phone', $buyer->phone)
        ->assertSet('points_earned', 0)
        ->set('points_earned', 100)->set('points_used', 20)
        ->call('save')->assertHasNoErrors();
    $sale = Invoice::firstOrFail();
    expect($buyer->fresh()->points)->toBe(40)
        ->and($sale->points_earned)->toBe(0)
        ->and($sale->points_used)->toBe(0)
        ->and(BuyerPointLog::count())->toBe(0);
    Livewire::test(Buyers::class)->assertDontSee('wire:click="openPoints', false);
});

test('loyalty can be enabled in settings independently for each shop', function () {
    Setting::firstOrCreate([])->update(['loyalty_points_enabled' => false]);
    Livewire::test(Settings::class)->set('loyalty_points_enabled', true)
        ->call('save')->assertHasNoErrors();
    expect(LoyaltyPoints::enabled())->toBeTrue();
    $other = Tenant::factory()->create();
    Tenancy::runAs($other->id, fn () => Setting::create(['loyalty_points_enabled' => false]));
    expect(LoyaltyPoints::enabled())->toBeTrue()
        ->and(Tenancy::runAs($other->id, fn () => LoyaltyPoints::enabled()))->toBeFalse();
});

test('walk in sales still open in edit and preserve their split payments', function () {
    vehicleSaleForm()->set('walk_in', true)->set('payments.0.amount', 1000)
        ->call('addPayment')->set('payments.1.payment_type_id', $this->kpay->id)
        ->call('save')->assertHasNoErrors();
    $sale = Invoice::firstOrFail();
    Livewire::test(InvoiceEdit::class, ['invoice' => $sale])->call('save')->assertHasNoErrors();
    expect($sale->fresh()->buyer_name)->toBeNull()
        ->and((float) $sale->fresh()->paid_amount)->toBe(2000.0)
        ->and($sale->payments()->count())->toBe(2);
});

test('create sale has one sidebar shortcut and no removed input controls', function () {
    $page = Livewire::test(InvoiceCreate::class)->assertSee('Create Sale');
    foreach (['invoice_number', 'shop_id', 'order_status', 'transition_id', 'township_id', 'delivery_id', 'delivery_cost', 'discount'] as $field) {
        $page->assertDontSee('id="'.$field.'"', false);
    }
    $this->get(route('invoices.create'))->assertOk()->assertSee('Create Sale');
});
