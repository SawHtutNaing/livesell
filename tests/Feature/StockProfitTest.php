<?php

use App\Livewire\Credit\Receivables;
use App\Livewire\Dashboard;
use App\Livewire\InvoiceCreate;
use App\Livewire\InvoiceEdit;
use App\Livewire\InvoiceList;
use App\Livewire\InvoiceRefund;
use App\Livewire\Items;
use App\Livewire\Reports\ProfitLossReport;
use App\Models\Invoice;
use App\Models\Item;
use App\Models\ItemLog;
use App\Models\Role;
use App\Models\Shop;
use App\Models\Tenant;
use App\Models\Township;
use App\Models\Unit;
use App\Models\User;
use App\Support\Profit;
use App\Support\UnitStockRepair;
use Livewire\Livewire;

beforeEach(function () {
    $this->withoutVite();
    Role::firstOrCreate(['name' => 'admin']);
    $this->user = User::factory()->create(['tenant_id' => Tenant::factory()->create()->id]);
    $this->actingAs($this->user);

    $this->piece = Unit::create(['name' => 'ထည်', 'count' => 1]);
    $this->dozen = Unit::create(['name' => 'ဒါဇင်', 'count' => 12]);
    $this->item = Item::create([
        'name' => 'Cotton Tee', 'code' => 'CT-1', 'input_date' => now(), 'quantity' => 30,
        'each_price' => 3000, 'total_cost_price' => 90000, 'left_stock' => 30,
    ]);
    $this->item->units()->attach($this->piece->id, ['price' => 5000, 'tenant_id' => $this->user->tenant_id]);
    $this->item->units()->attach($this->dozen->id, ['price' => 50000, 'tenant_id' => $this->user->tenant_id]);
    $this->shop = Shop::create(['name' => 'Main', 'phone' => '09', 'address' => 'Yangon']);
    $this->township = Township::create(['name' => 'Bago']);
});

function sellLines(array $lines, string $phone = '0911111')
{
    $test = Livewire::test(InvoiceCreate::class)
        ->set('buyer_name', 'Ma Hla')
        ->set('buyer_phone', $phone)
        ->set('shop_id', test()->shop->id)
        ->set('township_id', test()->township->id);

    foreach ($lines as $i => [$unit, $qty]) {
        if ($i > 0) {
            $test->call('addItem');
        }
        $test->call('selectItem', $i, test()->item->id)
            ->call('selectItemUnit', $i, $unit->id)
            ->set("invoiceItems.$i.quantity", $qty);
    }

    return $test->call('save');
}

test('selling a dozen takes 12 pieces off stock', function () {
    sellLines([[$this->dozen, 1], [$this->piece, 3]])->assertHasNoErrors();

    expect($this->item->fresh()->left_stock)->toBe(30 - 12 - 3);
});

test('stock check counts pieces across all lines of the invoice', function () {
    // 2 dozen (24) + 7 pieces = 31 > 30
    sellLines([[$this->dozen, 2], [$this->piece, 7]])->assertHasErrors('invoiceItems.0.quantity');

    expect(Invoice::count())->toBe(0)
        ->and($this->item->fresh()->left_stock)->toBe(30);
});

test('scanning stops at the pieces in stock', function () {
    $this->item->update(['barcode' => '111', 'left_stock' => 2]);

    Livewire::test(InvoiceCreate::class)
        ->set('scanCode', '111')->call('scan')->assertHasNoErrors()
        ->set('scanCode', '111')->call('scan')->assertHasNoErrors()
        ->set('scanCode', '111')->call('scan')->assertHasErrors('scanCode')
        ->assertSet('invoiceItems.0.quantity', 2);
});

test('editing a sale from 1 dozen to 2 pieces gives 10 pieces back', function () {
    sellLines([[$this->dozen, 1]]);
    $invoice = Invoice::latest('id')->first();
    expect($this->item->fresh()->left_stock)->toBe(18);

    Livewire::test(InvoiceEdit::class, ['invoice' => $invoice])
        ->call('selectItemUnit', 0, $this->piece->id)
        ->set('invoiceItems.0.quantity', 2)
        ->call('save')
        ->assertHasNoErrors();

    expect($this->item->fresh()->left_stock)->toBe(28);
});

test('refunding a dozen puts 12 pieces back, deleting a sale too', function () {
    sellLines([[$this->dozen, 2]]);
    $sale = Invoice::latest('id')->first();
    expect($this->item->fresh()->left_stock)->toBe(6);

    Livewire::test(InvoiceRefund::class, ['invoice' => $sale])
        ->set('lines.0.quantity', 1)->call('save')->assertHasNoErrors();
    expect($this->item->fresh()->left_stock)->toBe(18);

    $refund = Invoice::where('invoice_type', 'return')->first();
    Livewire::test(InvoiceList::class)->set('invoiceIdToDelete', $refund->id)->call('deleteInvoiceConfirmed');
    expect($this->item->fresh()->left_stock)->toBe(6);

    Livewire::test(InvoiceList::class)->set('invoiceIdToDelete', $sale->id)->call('deleteInvoiceConfirmed');
    expect($this->item->fresh()->left_stock)->toBe(30);
});

test('the cost price at the time of sale is kept for profit', function () {
    sellLines([[$this->dozen, 1], [$this->piece, 2]]); // 50,000 + 10,000 = 60,000

    $lines = Invoice::latest('id')->first()->items;
    expect($lines->pluck('unit_cost')->map(fn ($c) => (float) $c)->all())->toBe([3000.0, 3000.0]);

    // The cost goes up later: the old sale's profit does not change
    $this->item->update(['each_price' => 4000]);

    $summary = Profit::summary(now()->startOfMonth(), now()->endOfMonth());
    expect($summary['sales'])->toBe(60000.0)
        ->and($summary['cogs'])->toBe(42000.0)           // 14 pieces × 3,000
        ->and($summary['gross_profit'])->toBe(18000.0)
        ->and($summary['net_profit'])->toBe(18000.0);

    Livewire::test(ProfitLossReport::class)
        ->assertSet('totalCogs', 42000.0)
        ->assertSet('profitLoss', 18000.0)
        ->assertSee('Gross profit');
});

test('a restocked refund takes its cost back out of cost of goods sold', function () {
    sellLines([[$this->piece, 4]]); // 20,000, cost 12,000
    $sale = Invoice::latest('id')->first();

    Livewire::test(InvoiceRefund::class, ['invoice' => $sale])
        ->set('lines.0.quantity', 1)->call('save');      // back on the shelf

    $summary = Profit::summary(now()->startOfMonth(), now()->endOfMonth());
    expect($summary['refunds'])->toBe(5000.0)
        ->and($summary['cogs'])->toBe(9000.0)
        ->and($summary['net_profit'])->toBe(6000.0);
});

test('items at or below their alert show on the dashboard', function () {
    $this->item->update(['low_stock_alert' => 5, 'left_stock' => 4]);
    Item::create([
        'name' => 'Plenty', 'code' => 'PL-1', 'input_date' => now(), 'quantity' => 50,
        'each_price' => 1, 'total_cost_price' => 50, 'left_stock' => 50, 'low_stock_alert' => 5,
    ]);

    expect(Item::lowStock()->pluck('code')->all())->toBe(['CT-1']);

    Livewire::test(Dashboard::class)
        ->assertViewHas('lowStockCount', 1)
        ->assertSee('Low stock')
        ->assertSee('Cotton Tee')
        ->assertDontSee('Plenty');

    Livewire::test(Items::class)->set('lowStockOnly', true)
        ->assertSee('Cotton Tee')->assertDontSee('PL-1');
});

test('the low stock alert is saved from the item form', function () {
    $this->item->update([
        'category_id' => \App\Models\Category::create(['name' => 'Tops'])->id,
        'owner_id' => \App\Models\Owner::create(['name' => 'Shop'])->id,
    ]);

    Livewire::test(Items::class)
        ->call('edit', $this->item->id)
        ->set('low_stock_alert', '8')
        ->call('save')
        ->assertHasNoErrors();

    expect($this->item->fresh()->low_stock_alert)->toBe(8);
});

test('the statement has the unpaid invoices and totals', function () {
    sellLines([[$this->piece, 2]]);       // 10,000
    $invoice = Invoice::latest('id')->first();
    $invoice->update(['paid_amount' => 4000, 'due_date' => now()->subDays(3)->toDateString()]);

    $data = Livewire::test(Receivables::class)
        ->call('open', $invoice->buyer_id)
        ->instance()->statementData();

    expect($data['customer']['name'])->toBe('Ma Hla')
        ->and($data['invoices'])->toHaveCount(1)
        ->and($data['invoices'][0]['balance'])->toBe(6000.0)
        ->and($data['invoices'][0]['overdue'])->toBeTrue()
        ->and($data['invoices'][0]['days_overdue'])->toBe(3)
        ->and($data['totals']['balance'])->toBe(6000.0)
        ->and($data['totals']['overdue'])->toBe(6000.0)
        ->and($data['shop']['name'])->not->toBeEmpty();
});

test('old dozen sales can be corrected once', function () {
    // A sale saved by the old version: 2 dozen took only 2 pieces off
    $sale = Invoice::create([
        'invoice_number' => 'DD000001', 'invoice_type' => 'sell', 'buyer_name' => 'Old', 'buyer_phone' => '09',
        'seller_id' => $this->user->id, 'received_date' => now()->toDateString(),
        'total_price' => 100000, 'discount' => 0, 'net_total' => 100000, 'order_status' => 'completed',
    ]);
    $sale->items()->create(['item_id' => $this->item->id, 'unit_id' => $this->dozen->id, 'quantity' => 2, 'each_price' => 50000]);
    $this->item->update(['left_stock' => 28]);

    $before = now()->addMinute();
    $plan = UnitStockRepair::plan($this->user->tenant_id, $before);
    expect($plan)->toHaveCount(1)
        ->and($plan[0]->change)->toBe(-22)
        ->and($this->item->fresh()->left_stock)->toBe(28); // only a preview

    UnitStockRepair::apply($this->user->tenant_id, $before, $this->user->id);
    expect($this->item->fresh()->left_stock)->toBe(6)
        ->and(ItemLog::where('item_id', $this->item->id)->where('type', 'out')->value('quantity'))->toBe(22);

    // Lines saved after the cut-off are left alone
    expect(UnitStockRepair::plan($this->user->tenant_id, now()->subMinute()))->toHaveCount(0);
});
