<?php

use App\Livewire\InvoiceCreate;
use App\Livewire\InvoiceList;
use App\Livewire\InvoiceRefund;
use App\Models\Invoice;
use App\Models\Item;
use App\Models\Unit;
use App\Models\User;
use App\Support\InvoiceNumbers;
use App\Support\Tenancy;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

beforeEach(function () {
    $this->withoutVite();
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
    $this->travelTo(CarbonImmutable::parse('2026-12-05 10:00:00', 'Asia/Yangon'));
});

function unnumberedInvoice(array $attributes = []): Invoice
{
    return Invoice::create($attributes + [
        'invoice_type' => 'sell', 'seller_id' => test()->user->id,
        'buyer_name' => 'Customer', 'total_price' => 100, 'net_total' => 100,
        'received_date' => '2026-11-01',
    ]);
}

test('application and PHP timezone stay in Myanmar when the environment requests UTC', function () {
    $old = getenv('APP_TIMEZONE');
    putenv('APP_TIMEZONE=UTC');
    try {
        $appConfig = require config_path('app.php');
        expect($appConfig['timezone'])->toBe('Asia/Yangon')
            ->and(config('app.timezone'))->toBe('Asia/Yangon')
            ->and(date_default_timezone_get())->toBe('Asia/Yangon');
    } finally {
        $old === false ? putenv('APP_TIMEZONE') : putenv('APP_TIMEZONE='.$old);
    }
});

test('sales and refunds have separate daily counters and ignore editable received dates', function () {
    $first = unnumberedInvoice();
    $stale = Invoice::findOrFail($first->id);
    expect(InvoiceNumbers::assign($first))->toBe('EON-20261205-0001')
        ->and(InvoiceNumbers::assign($stale))->toBe('EON-20261205-0001')
        ->and(InvoiceNumbers::assign(unnumberedInvoice(['invoice_type' => 'return'])))->toBe('RF-20261205-0001')
        ->and(InvoiceNumbers::assign(unnumberedInvoice()))->toBe('EON-20261205-0002');
});

test('the counter rolls over at Myanmar midnight rather than UTC midnight', function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-04 17:29:59', 'UTC'));
    expect(now()->format('Y-m-d H:i:s'))->toBe('2026-12-04 23:59:59')
        ->and(InvoiceNumbers::assign(unnumberedInvoice()))->toBe('EON-20261204-0001');

    $this->travelTo(CarbonImmutable::parse('2026-12-04 17:30:00', 'UTC'));
    expect(now()->format('Y-m-d H:i:s'))->toBe('2026-12-05 00:00:00')
        ->and(InvoiceNumbers::assign(unnumberedInvoice()))->toBe('EON-20261205-0001')
        ->and(InvoiceNumbers::assign(unnumberedInvoice()))->toBe('EON-20261205-0002');
});

test('shop accounts have independent counters', function () {
    expect(InvoiceNumbers::assign(unnumberedInvoice()))->toBe('EON-20261205-0001');
    $other = User::factory()->create();
    Tenancy::runAs($other->tenant_id, function () use ($other) {
        expect(InvoiceNumbers::assign(unnumberedInvoice(['seller_id' => $other->id])))->toBe('EON-20261205-0001');
    });
    expect(InvoiceNumbers::assign(unnumberedInvoice()))->toBe('EON-20261205-0002');
});

test('deleting the latest invoice never reuses its number and assigning twice is idempotent', function () {
    $first = unnumberedInvoice();
    expect(InvoiceNumbers::assign($first))->toBe('EON-20261205-0001')
        ->and($first->fresh()->invoice_number)->toBe('EON-20261205-0001');

    $this->travelTo(now()->addDay());
    expect(InvoiceNumbers::assign($first))->toBe('EON-20261205-0001');
    $this->travelBack();
    $this->travelTo(CarbonImmutable::parse('2026-12-05 10:00:00', 'Asia/Yangon'));
    $first->delete();
    expect(InvoiceNumbers::assign(unnumberedInvoice()))->toBe('EON-20261205-0002');
});

test('a failed sale rolls back its counter along with the invoice', function () {
    try {
        DB::transaction(function () {
            InvoiceNumbers::assign(unnumberedInvoice());
            throw new RuntimeException('Simulated stock failure');
        });
    } catch (RuntimeException $e) {
        expect($e->getMessage())->toBe('Simulated stock failure');
    }
    expect(Invoice::count())->toBe(0)
        ->and(InvoiceNumbers::assign(unnumberedInvoice()))->toBe('EON-20261205-0001');
});

test('legacy numbers are preserved and do not consume new numbers', function () {
    $legacy = unnumberedInvoice(['invoice_number' => 'DD000123']);
    expect(InvoiceNumbers::assign($legacy))->toBe('DD000123')
        ->and(InvoiceNumbers::assign(unnumberedInvoice()))->toBe('EON-20261205-0001');
});

test('sequence grows beyond four digits without wrapping', function () {
    InvoiceNumbers::assign(unnumberedInvoice());
    DB::table('invoice_number_sequences')->update(['last_number' => 9999]);
    expect(InvoiceNumbers::assign(unnumberedInvoice()))->toBe('EON-20261205-10000');
});

test('sale, copy and refund screens all use the new numbering', function () {
    $piece = Unit::firstOrCreate(['name' => 'Pcs']);
    $item = Item::create([
        'name' => 'Shirt', 'code' => 'SH-1', 'input_date' => now(), 'quantity' => 10,
        'each_price' => 50, 'total_cost_price' => 500, 'left_stock' => 10,
    ]);
    $item->unitPrices()->where('unit_id', $piece->id)->update(['price' => 100]);

    Livewire::test(InvoiceCreate::class)
        ->assertSet('received_date', '2026-12-05')
        ->set('buyer_name', 'Customer')->set('buyer_phone', '09123456789')
        ->set('received_date', '2026-11-01')
        ->call('selectItem', 0, $item->id)->call('selectItemUnit', 0, $piece->id)
        ->call('save')->assertHasNoErrors();

    $sale = Invoice::where('invoice_type', 'sell')->firstOrFail();
    expect($sale->invoice_number)->toBe('EON-20261205-0001');
    Livewire::test(InvoiceList::class)->call('copyInvoice', $sale->id)->assertHasNoErrors();
    expect(Invoice::latest('id')->value('invoice_number'))->toBe('EON-20261205-0002');

    Livewire::test(InvoiceRefund::class, ['invoice' => $sale])
        ->set('lines.0.quantity', 1)->set('refund_date', '2026-11-02')
        ->call('save')->assertHasNoErrors();
    expect(Invoice::where('invoice_type', 'return')->value('invoice_number'))->toBe('RF-20261205-0001');
});
