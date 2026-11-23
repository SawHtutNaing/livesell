<?php

use App\Livewire\Credit\Payables;
use App\Livewire\Credit\PurchaseCreate;
use App\Livewire\Credit\Receivables;
use App\Livewire\InvoiceCreate;
use App\Livewire\InvoiceList;
use App\Livewire\ItemLogs;
use App\Models\Buyer;
use App\Models\Invoice;
use App\Models\InvoicePayment;
use App\Models\Item;
use App\Models\ItemLog;
use App\Models\Purchase;
use App\Models\Role;
use App\Models\Shop;
use App\Models\Supplier;
use App\Models\Tenant;
use App\Models\Township;
use App\Models\Unit;
use App\Models\User;
use App\Support\Credit;
use Livewire\Livewire;

beforeEach(function () {
    $this->withoutVite();
    Role::firstOrCreate(['name' => 'admin']);
    $this->user = User::factory()->create(['tenant_id' => Tenant::factory()->create()->id]);
    $this->actingAs($this->user);

    $this->piece = Unit::firstOrCreate(['name' => 'Pcs']);
    $this->item = Item::create([
        'name' => 'Pajama Set', 'code' => 'PJ-1', 'barcode' => '8850001112223', 'input_date' => now(), 'quantity' => 20,
        'each_price' => 10000, 'total_cost_price' => 200000, 'left_stock' => 20,
    ]);
    $this->item->unitPrices()->where('unit_id', $this->piece->id)->update(['price' => 25000, 'tenant_id' => $this->user->tenant_id]);
    $this->shop = Shop::create(['name' => 'Main', 'phone' => '09', 'address' => 'Yangon']);
    $this->township = Township::create(['name' => 'Bago']);
});

function newSale(int $qty, float $paidNow, string $phone = '0911111')
{
    return Livewire::test(InvoiceCreate::class)
        ->set('buyer_name', 'Ma Hla')
        ->set('buyer_phone', $phone)
        ->set('shop_id', test()->shop->id)
        ->set('township_id', test()->township->id)
        ->call('selectItem', 0, test()->item->id)
        ->call('selectItemUnit', 0, test()->piece->id)
        ->set('invoiceItems.0.quantity', $qty)
        ->set('paid_now', $paidNow)
        ->call('save');
}

test('paid now follows the total until it is changed', function () {
    Livewire::test(InvoiceCreate::class)
        ->call('selectItem', 0, $this->item->id)
        ->call('selectItemUnit', 0, $this->piece->id)
        ->set('invoiceItems.0.quantity', 2)
        ->assertSet('paid_now', 50000.0)
        ->set('paid_now', 20000)
        ->set('invoiceItems.0.quantity', 3)
        ->assertSet('paid_now', 20000.0)
        ->call('payInFull')
        ->assertSet('paid_now', 75000.0);
});

test('a credit sale leaves a balance the customer owes', function () {
    newSale(2, 20000)->assertHasNoErrors();

    $invoice = Invoice::latest('id')->first();
    expect((float) $invoice->paid_amount)->toBe(20000.0)
        ->and($invoice->balance())->toBe(30000.0)
        ->and(InvoicePayment::where('invoice_id', $invoice->id)->sum('amount'))->toEqual(20000)
        ->and(Credit::totalReceivable())->toBe(30000.0);

    newSale(1, 25000, '0922222');
    expect(Credit::totalReceivable())->toBe(30000.0); // the cash sale owes nothing
});

test('receiving a payment pays the oldest invoices first and cannot be more than owed', function () {
    newSale(1, 0);  // owes 25,000
    newSale(2, 10000); // owes 40,000
    $buyer = Buyer::where('phone', '0911111')->first();
    [$first, $second] = Invoice::orderBy('id')->get();

    Livewire::test(Receivables::class)
        ->call('open', $buyer->id)
        ->assertSet('amount', 65000.0)
        ->set('amount', 99999)->call('receive')->assertHasErrors('amount')
        ->set('amount', 30000)->call('receive')->assertHasNoErrors();

    expect($first->fresh()->balance())->toBe(0.0)
        ->and($second->fresh()->balance())->toBe(35000.0);

    // Deleting a payment puts the amount back
    $payment = InvoicePayment::where('invoice_id', $second->id)->latest('id')->first();
    Credit::deleteInvoicePayment($payment);
    expect($second->fresh()->balance())->toBe(40000.0);
});

test('credit invoices can be filtered and show a receive link', function () {
    newSale(1, 0);
    newSale(1, 25000, '0922222');

    Livewire::test(InvoiceList::class)
        ->set('paymentStatus', 'credit')
        ->assertViewHas('invoices', fn ($invoices) => $invoices->count() === 1)
        ->assertSee('Owes 25,000');
});

test('a purchase on credit adds stock and is owed to the supplier', function () {
    $supplier = Supplier::create(['name' => 'Shwe Pyo']);

    Livewire::test(PurchaseCreate::class)
        ->set('supplier_id', $supplier->id)
        ->set('scanCode', '8850001112223')->call('scan')
        ->call('setLineUnit', 0, $this->piece->id)
        ->set('lines.0.quantity', 2)
        ->set('lines.0.unit_cost', 9000)
        ->set('paid_now', 5000)
        ->call('save')
        ->assertHasNoErrors();

    $purchase = Purchase::firstOrFail();
    expect($purchase->purchase_number)->toStartWith('PO')
        ->and((float) $purchase->total)->toBe(18000.0)
        ->and($purchase->balance())->toBe(13000.0)
        ->and($this->item->fresh()->left_stock)->toBe(22)
        ->and((float) $this->item->unitPrices()->where('unit_id', $this->piece->id)->value('cost_price'))->toBe(9000.0)
        ->and(Credit::totalPayable())->toBe(13000.0);

    Livewire::test(Payables::class)
        ->call('open', $supplier->id)
        ->set('amount', 13000)->call('pay')->assertHasNoErrors();
    expect($purchase->fresh()->balance())->toBe(0.0);
});

test('stock from a purchase is changed on the purchase, and deleting it takes the stock back', function () {
    $supplier = Supplier::create(['name' => 'Shwe Pyo']);
    $purchase = \App\Support\Purchasing::create(
        ['supplier_id' => $supplier->id, 'purchase_date' => now()->toDateString(), 'due_date' => null, 'note' => null],
        [['item_id' => $this->item->id, 'unit_id' => $this->item->unitPrices()->whereHas('unit', fn ($q) => $q->where('name', 'Pcs'))->value('unit_id'), 'quantity' => 5, 'unit_cost' => 9000]],
        0, null,
    );
    $log = ItemLog::latest('id')->first();

    Livewire::test(ItemLogs::class, ['item' => $this->item])->call('edit', $log->id)->assertSet('editing', null);

    \App\Support\Purchasing::delete($purchase);
    expect($this->item->fresh()->left_stock)->toBe(20)
        ->and(ItemLog::find($log->id))->toBeNull()
        ->and(Purchase::count())->toBe(0);
});

test('the due date of an unpaid invoice can be changed from receivables', function () {
    newSale(2, 10000)->assertHasNoErrors();
    $invoice = Invoice::latest('id')->first();

    $page = Livewire::test(Receivables::class)
        ->call('open', $invoice->buyer_id)
        ->call('updateDueDate', $invoice->id, '2026-12-15')
        ->assertHasNoErrors();
    expect($invoice->fresh()->due_date->toDateString())->toBe('2026-12-15');

    $page->call('updateDueDate', $invoice->id, '');
    expect($invoice->fresh()->due_date)->toBeNull();

    $page->call('updateDueDate', $invoice->id, 'not a date')->assertHasErrors('due_date.' . $invoice->id);
});
