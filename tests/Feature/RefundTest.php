<?php

use App\Livewire\InvoiceList;
use App\Livewire\InvoiceRefund;
use App\Livewire\Reports\ProfitLossReport;
use App\Livewire\Reports\RefundReport;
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

    $piece = Unit::firstOrCreate(['name' => 'Pcs']);
    $this->item = Item::create([
        'name' => 'Silk Longyi', 'code' => 'LG-1', 'input_date' => now(), 'quantity' => 10,
        'each_price' => 10000, 'total_cost_price' => 100000, 'left_stock' => 7,
    ]);

    // A sale of 3 pieces at 20,000 with 2,000 delivery
    $this->sale = Invoice::create([
        'invoice_number' => 'DD000001', 'invoice_type' => 'sell', 'buyer_name' => 'Ma Hla', 'buyer_phone' => '0911',
        'seller_id' => $this->user->id, 'received_date' => now()->toDateString(),
        'total_price' => 60000, 'discount' => 0, 'delivery_cost' => 2000, 'net_total' => 62000, 'order_status' => 'completed',
    ]);
    $this->sale->items()->create(['item_id' => $this->item->id, 'unit_id' => $piece->id, 'quantity' => 3, 'each_price' => 20000]);
});

test('a partial refund returns money and puts items back in stock', function () {
    Livewire::test(InvoiceRefund::class, ['invoice' => $this->sale])
        ->set('lines.0.quantity', 1)
        ->assertSet('refund_amount', 20000.0)
        ->set('reason', 'Wrong size')
        ->call('save')
        ->assertHasNoErrors();

    $refund = Invoice::where('invoice_type', 'return')->firstOrFail();
    expect($refund->invoice_number)->toStartWith('RF')
        ->and((float) $refund->net_total)->toBe(20000.0)
        ->and($refund->original_invoice_id)->toBe($this->sale->id)
        ->and($refund->restocked)->toBeTrue()
        ->and($this->item->fresh()->left_stock)->toBe(8);
});

test('you cannot refund more pieces or money than were sold', function () {
    Livewire::test(InvoiceRefund::class, ['invoice' => $this->sale])
        ->set('lines.0.quantity', 2)->call('save')->assertHasNoErrors();

    Livewire::test(InvoiceRefund::class, ['invoice' => $this->sale->fresh()])
        ->set('lines.0.quantity', 5)
        ->assertSet('lines.0.quantity', 1) // only 1 left to refund
        ->set('refund_amount', 99999)
        ->call('save')
        ->assertHasErrors('refund_amount');
});

test('a refund can skip restocking damaged items', function () {
    Livewire::test(InvoiceRefund::class, ['invoice' => $this->sale])
        ->set('lines.0.quantity', 1)->set('restock', false)->call('save')->assertHasNoErrors();

    expect($this->item->fresh()->left_stock)->toBe(7);
});

test('deleting a refund undoes its stock change; a sale with refunds cannot be deleted', function () {
    Livewire::test(InvoiceRefund::class, ['invoice' => $this->sale])
        ->set('lines.0.quantity', 2)->call('save');
    $refund = Invoice::where('invoice_type', 'return')->firstOrFail();
    expect($this->item->fresh()->left_stock)->toBe(9);

    Livewire::test(InvoiceList::class)->set('invoiceIdToDelete', $this->sale->id)->call('deleteInvoiceConfirmed');
    expect(Invoice::find($this->sale->id))->not->toBeNull();

    Livewire::test(InvoiceList::class)->set('invoiceIdToDelete', $refund->id)->call('deleteInvoiceConfirmed');
    expect(Invoice::find($refund->id))->toBeNull()
        ->and($this->item->fresh()->left_stock)->toBe(7);
});

test('refunds show in the refund report and reduce profit', function () {
    Livewire::test(InvoiceRefund::class, ['invoice' => $this->sale])
        ->set('lines.0.quantity', 1)->call('save');

    Livewire::test(RefundReport::class)
        ->assertViewHas('refundCount', 1)
        ->assertViewHas('totalRefunded', 20000.0)
        ->assertViewHas('piecesReturned', ['Pcs' => 1])
        ->assertSee('Silk Longyi');

    Livewire::test(ProfitLossReport::class)
        ->assertSet('totalRevenue', 62000)
        ->assertSet('totalRefunds', 20000);
});

test('demo data includes some refunds', function () {
    \App\Support\DemoShopData::seed($this->user->tenant, $this->user);

    expect(Invoice::where('invoice_type', 'return')->count())->toBeGreaterThan(0)
        ->and(Invoice::where('invoice_type', 'return')->whereNull('original_invoice_id')->count())->toBe(0)
        ->and(Item::where('left_stock', '<', 0)->count())->toBe(0);
});
