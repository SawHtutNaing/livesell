<?php

use App\Exports\InventoryReportExport;
use App\Exports\ItemsExport;
use App\Livewire\Credit\Payables;
use App\Livewire\Credit\PurchaseCreate;
use App\Livewire\Credit\Purchases;
use App\Livewire\ItemCreate;
use App\Livewire\ItemHistory;
use App\Livewire\ItemLogs;
use App\Livewire\Items;
use App\Livewire\Reports\DeadStockReport;
use App\Livewire\Reports\InventoryReport;
use App\Models\Category;
use App\Models\Item;
use App\Models\ItemLog;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Models\SupplierPayment;
use App\Models\Tenant;
use App\Models\User;
use App\Support\Credit;
use App\Support\Purchasing;
use App\Support\Tenancy;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

beforeEach(function () {
    $this->withoutVite();
    $this->actingAs(User::factory()->create());
    $this->category = Category::create(['name' => 'Parts']);
});

function supplierItemForm(string $code = 'BP')
{
    return Livewire::test(ItemCreate::class)->set('name', 'Part '.$code)
        ->set('code', $code)->set('category_id', test()->category->id);
}

function supplierPurchase(Item $item, ?Supplier $supplier, int $paid = 0): Purchase
{
    return Purchasing::create([
        'supplier_id' => $supplier?->id,
        'purchase_date' => now()->toDateString(),
        'due_date' => today()->subDay()->toDateString(),
    ], [['item_id' => $item->id, 'quantity' => 2, 'unit_cost' => 100]], $paid, null);
}

test('a shop with no suppliers can add a future item and pay for its first purchase in full', function () {
    supplierItemForm()->assertSee('Supplier (optional)')->set('supplier_id', '')
        ->set('quantity', '0')->set('each_price', '')->call('save')->assertHasNoErrors();
    $item = Item::sole();
    expect($item->supplier_id)->toBeNull()->and($item->left_stock)->toBe(0)
        ->and($item->logs()->count())->toBe(0)->and(Purchase::count())->toBe(0);

    Livewire::test(PurchaseCreate::class)->set('scanCode', 'BP')->call('scan')
        ->set('lines.0.quantity', 3)->set('lines.0.unit_cost', 250)
        ->call('save')->assertHasErrors(['supplier_id' => 'required'])
        ->set('unknown_supplier', true)->assertHasNoErrors('supplier_id')
        ->call('save')->assertHasNoErrors()->assertRedirect(route('purchases.index'));
    $purchase = Purchase::sole();
    expect($purchase->supplier_id)->toBeNull()->and($purchase->balance())->toBe(0.0)
        ->and(SupplierPayment::sole()->supplier_id)->toBeNull()
        ->and((float) SupplierPayment::sole()->amount)->toBe(750.0)
        ->and($item->fresh()->left_stock)->toBe(3)->and($item->logs()->count())->toBe(1)
        ->and(Supplier::count())->toBe(0);
    Purchasing::delete($purchase);
    expect($item->fresh()->left_stock)->toBe(0)->and(ItemLog::count())->toBe(0)
        ->and(SupplierPayment::count())->toBe(0);
});

test('unknown overrides stale supplier IDs and unchecking requires a fresh selection', function () {
    $supplier = Supplier::create(['name' => 'Parts store']);
    supplierItemForm()->set('supplier_id', $supplier->id)->set('quantity', 0)->call('save')->assertHasNoErrors();
    $item = Item::sole();
    Livewire::test(PurchaseCreate::class)->assertSet('supplier_id', null)
        ->set('supplier_id', $supplier->id)->set('unknown_supplier', true)->assertSet('supplier_id', null)
        ->call('addItem', $item->id)->set('lines.0.unit_cost', 120)->set('paid_now', 20)
        ->set('unknown_supplier', false)->call('save')->assertHasErrors('supplier_id')
        ->set('unknown_supplier', true)->set('supplier_id', $supplier->id)
        ->call('save')->assertHasNoErrors();
    expect(Purchase::sole()->supplier_id)->toBeNull()->and(Purchase::sole()->balance())->toBe(100.0)
        ->and(SupplierPayment::sole()->supplier_id)->toBeNull()->and($item->fresh()->supplier_id)->toBe($supplier->id);

    Livewire::test(PurchaseCreate::class)->set('unknown_supplier', true)->set('unknown_supplier', false)
        ->set('supplier_id', $supplier->id)->call('addItem', $item->id)->call('save')->assertHasNoErrors();
    expect(Purchase::latest('id')->first()->supplier_id)->toBe($supplier->id);
});

test('known and unknown purchases can mix items with different optional suppliers', function () {
    $first = Supplier::create(['name' => 'First supplier']);
    $other = Supplier::create(['name' => 'Other supplier']);
    supplierItemForm()->set('supplier_id', $first->id)->set('quantity', 3)->call('save')->assertHasNoErrors();
    supplierItemForm('B')->set('quantity', 0)->call('save')->assertHasNoErrors();
    [$item, $blank] = Item::orderBy('id')->get();
    foreach ([false, true] as $unknown) {
        Livewire::test(PurchaseCreate::class)->set('supplier_id', $other->id)->set('unknown_supplier', $unknown)
            ->call('addItem', $item->id)->call('addItem', $blank->id)
            ->set('lines.0.unit_cost', 100)->set('lines.1.unit_cost', 50)->call('save')->assertHasNoErrors();
    }
    expect($item->fresh()->left_stock)->toBe(5)->and($blank->fresh()->left_stock)->toBe(2)
        ->and($blank->fresh()->supplier_id)->toBeNull();
    Livewire::test(Items::class)->call('edit', $item->id)->assertSet('supplier_id', $first->id)
        ->set('supplier_id', '')->call('save')->assertHasNoErrors();
    expect($item->fresh()->supplier_id)->toBeNull()->and($item->fresh()->left_stock)->toBe(5);
    Livewire::test(ItemHistory::class)->call('open', $item->id)
        ->assertCount('rows', 3)->assertSet('rows.0.supplier_name', 'Unknown supplier')
        ->assertSet('rows.1.supplier_name', 'Other supplier')->assertSet('rows.2.supplier_name', 'First supplier')
        ->set('supplierFilter', 'unknown')->assertCount('rows', 1)
        ->set('supplierFilter', 'known')->assertCount('rows', 2)
        ->call('switchTab', 'sell')->assertSet('supplierFilter', '')->assertDontSee('Supplier');
    Livewire::test(ItemLogs::class, ['item' => $item])->set('supplierFilter', (string) $first->id)
        ->assertViewHas('logs', fn ($logs) => $logs->total() === 1 && $logs->first()->supplier_id === $first->id)
        ->set('supplierFilter', (string) $other->id)
        ->assertViewHas('logs', fn ($logs) => $logs->total() === 1 && $logs->first()->stockSupplierName() === 'Other supplier');
});

test('unknown credit is isolated by purchase including partial payments, reversals and filters', function () {
    supplierItemForm()->set('quantity', 0)->call('save')->assertHasNoErrors();
    $item = Item::sole();
    $supplier = Supplier::create(['name' => 'Shop A']);
    $one = supplierPurchase($item, null, 20);
    $two = supplierPurchase($item, null);
    $known = supplierPurchase($item, $supplier);
    $paid = supplierPurchase($item, null, 200);
    expect(Credit::totalPayable())->toBe(580.0);

    Livewire::test(Purchases::class)->set('supplier_id', 'unknown')
        ->assertSee($one->purchase_number)->assertSee($two->purchase_number)->assertDontSee($known->purchase_number)
        ->assertSee(route('payables.index', ['purchase' => $one->id]), false)
        ->set('status', 'paid')->assertSee($paid->purchase_number)->assertDontSee($one->purchase_number)
        ->set('status', 'unpaid')->set('supplier_id', 'known')->assertSee($known->purchase_number)
        ->set('supplier_id', (string) $supplier->id)->assertDontSee($two->purchase_number);
    $ledger = Livewire::withQueryParams(['purchase' => $one->id])->test(Payables::class)
        ->assertViewHas('total', 580.0)->assertSet('amount', 180.0)->assertDontSee('Oldest purchases first')
        ->assertViewHas('payments', fn ($payments) => $payments->pluck('purchase_id')->all() === [$one->id])
        ->set('supplierFilter', 'unknown')->assertViewHas('total', 380.0)->assertViewHas('overdue', 380.0)
        ->assertViewHas('rows', fn ($rows) => $rows->count() === 2)
        ->set('search', $two->purchase_number)->assertViewHas('total', 200.0)
        ->set('search', '')->set('amount', 181)->call('pay')->assertHasErrors('amount')
        ->set('amount', 180)->call('pay')->assertHasNoErrors()->assertSee('All paid.');
    expect($one->fresh()->balance())->toBe(0.0)->and($two->fresh()->balance())->toBe(200.0)
        ->and($known->fresh()->balance())->toBe(200.0);
    $ledger->call('deletePayment', $paid->payments()->sole()->id)->call('deletePaymentConfirmed');
    expect($paid->fresh()->balance())->toBe(0.0);
    $payment = $one->payments()->latest('id')->first();
    $ledger->call('deletePayment', $payment->id)->call('deletePaymentConfirmed')
        ->assertSet('amount', 180.0)->call('close')->assertSet('unknownPurchaseId', null)
        ->call('open', $supplier->id)->assertSet('amount', 200.0)
        ->call('openPurchase', $two->id)->assertSet('supplierId', null)->assertViewHas('payments', fn ($p) => $p->isEmpty());
    expect($one->fresh()->balance())->toBe(180.0)
        ->and(fn () => Credit::pay(null, 1, null, today()->toDateString()))->toThrow(ValidationException::class)
        ->and(fn () => Credit::pay(null, 1, null, today()->toDateString(), null, $known))->toThrow(ValidationException::class);
});

test('item list, inventory totals and exports use the item supplier and exclude services from supplier filters', function () {
    $supplier = Supplier::create(['name' => 'Shop A']);
    supplierItemForm()->set('quantity', 2)->set('each_price', 120)->set('supplier_id', $supplier->id)->call('save')->assertHasNoErrors();
    supplierItemForm('ZZ')->set('quantity', 3)->set('each_price', 100)->call('save')->assertHasNoErrors();
    supplierItemForm('Svc')->set('supplier_id', $supplier->id)->set('is_service', true)->call('save')->assertHasNoErrors();
    expect(Item::where('is_service', true)->sole()->supplier_id)->toBeNull();
    Livewire::test(Items::class)->set('supplierFilter', 'unknown')->assertSee('Part ZZ')->assertDontSee('Part BP')->assertDontSee('Part Svc');
    Livewire::test(InventoryReport::class)->set('supplierFilter', (string) $supplier->id)
        ->assertSee('Part BP')->assertDontSee('Part ZZ')->assertViewHas('totalQuantity', 2)->assertViewHas('totalAmount', 240)
        ->set('supplierFilter', 'unknown')->assertViewHas('totalQuantity', 3)->assertViewHas('totalAmount', 300)
        ->call('resetFilters')->assertViewHas('totalQuantity', 5);
    $known = new ItemsExport('', null, null, false, 'known');
    $unknown = new InventoryReportExport(null, 0, '>', '', $this->category->id, 'unknown');
    expect($known->collection()->sole()['Supplier'])->toBe('Shop A')
        ->and($unknown->collection()->sole()['Supplier'])->toBe('Unknown supplier');
    Item::query()->update(['input_date' => today()->subDays(100)]);
    Livewire::test(DeadStockReport::class)->set('supplierFilter', 'unknown')
        ->assertSee('Part ZZ')->assertDontSee('Part BP')
        ->assertViewHas('totals', fn ($t) => (int) $t->pieces === 3)
        ->call('resetFilters')->assertViewHas('totals', fn ($t) => (int) $t->pieces === 5);
    $supplier->delete();
    expect(Item::whereNotNull('supplier_id')->count())->toBe(0)->and(ItemLog::whereNotNull('supplier_id')->count())->toBe(0);
});

test('other tenants and removed suppliers cannot be selected', function () {
    $foreign = Tenancy::runAs(Tenant::factory()->create()->id, fn () => Supplier::create(['name' => 'Other tenant']));
    supplierItemForm()->assertDontSee('Other tenant')->set('supplier_id', $foreign->id)
        ->call('save')->assertHasErrors('supplier_id')->set('supplier_id', null)
        ->set('quantity', -1)->call('save')->assertHasErrors('quantity')
        ->set('quantity', 0)->call('save')->assertHasNoErrors();
    $item = Item::sole();
    $local = Supplier::create(['name' => 'Expired']);
    $form = Livewire::test(PurchaseCreate::class)->assertDontSee('Other tenant')->call('addItem', $item->id)
        ->set('supplier_id', $foreign->id)->call('save')->assertHasErrors('supplier_id')
        ->set('supplier_id', $local->id);
    $local->delete();
    $form->call('save')->assertHasErrors('supplier_id');
    expect(Purchase::count())->toBe(0)->and($item->fresh()->left_stock)->toBe(0);
});

test('manual receipts retain their own optional supplier, stock out clears it and filters reset safely', function () {
    $supplier = Supplier::create(['name' => 'Manual supplier']);
    supplierItemForm()->set('quantity', 0)->call('save')->assertHasNoErrors();
    $item = Item::sole();
    $page = Livewire::test(ItemLogs::class, ['item' => $item])
        ->set('supplier_id', $supplier->id)->set('quantity', 3)->call('save')->assertHasNoErrors()
        ->assertSet('supplier_id', null);
    $receipt = ItemLog::sole();
    expect($receipt->stockSupplierName())->toBe($supplier->name);
    $page->set('quantity', 2)->call('save')->assertHasNoErrors()
        ->set('supplier_id', $supplier->id)->set('type', 'out')->call('save')->assertHasNoErrors()
        ->set('supplierFilter', 'unknown')->assertViewHas('logs', fn ($logs) => $logs->total() === 1)
        ->set('supplierFilter', 'known')->assertViewHas('logs', fn ($logs) => $logs->sole()->id === $receipt->id)
        ->set('supplierFilter', '')->assertViewHas('logs', fn ($logs) => $logs->total() === 3);
    expect(ItemLog::where('type', 'out')->sole()->supplier_id)->toBeNull()->and($item->fresh()->left_stock)->toBe(4);
    $page->call('edit', $receipt->id)->assertSet('supplier_id', $supplier->id)
        ->set('supplier_id', '')->call('save')->assertHasNoErrors();
    expect($receipt->fresh()->supplier_id)->toBeNull()->and($item->fresh()->left_stock)->toBe(4);
});

test('reducing opening quantity to zero after stock was used cannot make stock negative', function () {
    supplierItemForm()->set('quantity', 2)->call('save')->assertHasNoErrors();
    $item = Item::sole();
    Livewire::test(ItemLogs::class, ['item' => $item])->set('type', 'out')->call('save')->assertHasNoErrors();
    Livewire::test(Items::class)->call('edit', $item->id)->set('quantity', 0)->call('save')->assertHasErrors('quantity');
    expect($item->fresh()->left_stock)->toBe(1);
});
