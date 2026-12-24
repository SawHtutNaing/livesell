<?php

use App\Livewire\Credit\PurchaseCreate;
use App\Livewire\InvoiceCreate;
use App\Livewire\InvoiceEdit;
use App\Livewire\InvoiceList;
use App\Livewire\InvoiceRefund;
use App\Livewire\ItemCreate;
use App\Livewire\ItemHistory;
use App\Livewire\ItemLogs;
use App\Livewire\Items;
use App\Models\Category;
use App\Models\Invoice;
use App\Models\Item;
use App\Models\ItemLog;
use App\Models\Purchase;
use App\Models\Role;
use App\Models\Supplier;
use App\Models\Tenant;
use App\Models\User;
use App\Support\ItemImport;
use App\Support\ItemSizes;
use App\Support\Purchasing;
use App\Support\Stock;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

beforeEach(function () {
    $this->withoutVite();
    Role::firstOrCreate(['name' => 'admin']);
    $this->user = User::factory()->create(['tenant_id' => Tenant::factory()->create()->id]);
    $this->actingAs($this->user);
    $this->category = Category::create(['name' => 'Workshop']);
});

function makeVehicleService(): Item
{
    Livewire::test(ItemCreate::class)->set('is_service', true)
        ->set('name', 'Engine Tuning')->set('code', 'SVC-01')
        ->set('category_id', test()->category->id)
        ->set('retail_price', 30000)->set('wholesale_price', 20000)
        ->call('save')->assertHasNoErrors();
    return Item::where('code', 'SVC-01')->firstOrFail();
}

function sellVehicleService(Item $service, int $quantity = 3, float $price = 12500)
{
    return Livewire::test(InvoiceCreate::class)->set('walk_in', true)
        ->call('selectItem', 0, $service->id)->set('invoiceItems.0.price', $price)
        ->set('invoiceItems.0.quantity', $quantity)->call('save')->assertHasNoErrors();
}

test('service items need neither stock nor buy price and do not create stock logs', function () {
    $service = makeVehicleService();
    expect($service->is_service)->toBeTrue()
        ->and($service->quantity)->toBe(0)->and($service->left_stock)->toBe(0)
        ->and((float) $service->each_price)->toBe(0.0)
        ->and((float) $service->total_cost_price)->toBe(0.0)
        ->and($service->low_stock_alert)->toBeNull()->and(ItemLog::count())->toBe(0)
        ->and($service->referencePrices())->toBe(['retail' => 30000.0, 'wholesale' => 20000.0]);
    Livewire::test(ItemCreate::class)->set('is_service', true)
        ->assertDontSee('id="quantity"', false)->assertDontSee('id="each_price"', false)
        ->assertSee('Retail price')->assertSee('Wholesale price')->assertDontSee('Medium price');
});

test('service search and barcode scanning work even when stock is zero', function () {
    $service = makeVehicleService();
    Livewire::test(InvoiceCreate::class)->set('invoiceItems.0.search', 'Engine')
        ->assertSet('invoiceItems.0.searchResults.0.id', $service->id);
    Livewire::test(InvoiceCreate::class)->set('scanCode', 'SVC-01')->call('scan')
        ->assertHasNoErrors()->assertSet('invoiceItems.0.is_service', true)
        ->assertSet('invoiceItems.0.price', 30000.0)->set('invoiceItems.0.price', 12500)
        ->set('scanCode', 'SVC-01')->call('scan')->assertHasNoErrors()
        ->assertSet('invoiceItems.0.quantity', 2)->assertSet('invoiceItems.0.price', 12500);
});

test('price recalculation leaves the rest of the editable rows untouched on create and edit', function () {
    $service = makeVehicleService();
    sellVehicleService($service, 2);
    $create = Livewire::test(InvoiceCreate::class)->call('selectItem', 0, $service->id)
        ->set('invoiceItems.0.quantity', 2);
    $sale = Invoice::firstOrFail();
    $edit = Livewire::test(InvoiceEdit::class, ['invoice' => $sale]);

    foreach ([$create, $edit] as $form) {
        $rows = $form->get('invoiceItems');
        foreach (['', '5', '50', '500', '5000', '5000.25'] as $price) {
            $rows[0]['price'] = $price;
            $total = (float) $price * 2;
            $form->set('invoiceItems.0.price', $price)
                ->assertSet('invoiceItems', $rows)
                ->assertSet('net_total', $total)->assertSet('paid_now', $total)
                ->assertSee(number_format($total, 2));
        }
    }

    $edit->set('buyer_name', '')->call('save')->assertHasNoErrors();
    expect($sale->fresh()->buyer_name)->toBeNull()
        ->and((float) $sale->items()->firstOrFail()->each_price)->toBe(5000.25);
});

test('manual sale prices override both reference prices and service cost is always zero', function () {
    $service = makeVehicleService();
    $page = Livewire::test(InvoiceCreate::class)->set('walk_in', true)
        ->call('selectItem', 0, $service->id)
        ->assertSet('invoiceItems.0.reference_prices', ['retail' => 30000.0, 'wholesale' => 20000.0])
        ->assertSet('invoiceItems.0.price', 30000.0)
        ->assertSeeInOrder(['Retail price', 'Wholesale price', 'History'])
        ->set('invoiceItems.0.price', 12500)->set('invoiceItems.0.quantity', 3)
        ->call('save')->assertHasNoErrors();
    $sale = Invoice::firstOrFail();
    expect((float) $sale->net_total)->toBe(37500.0)
        ->and((float) $sale->items()->first()->each_price)->toBe(12500.0)
        ->and((float) $sale->items()->first()->unit_cost)->toBe(0.0)
        ->and($service->fresh()->left_stock)->toBe(0)
        ->and($service->defaultVariant()->fresh()->left_stock)->toBe(0)
        ->and(ItemLog::count())->toBe(0);
    Livewire::test(ItemHistory::class)->call('open', $service->id)
        ->assertSet('referencePrices', ['retail' => 30000.0, 'wholesale' => 20000.0])
        ->assertCount('rows', 0)->call('switchTab', 'sell')->assertSet('rows.0.price', 12500.0);
});

test('editing refunding and deleting service sales never change stock', function () {
    $service = makeVehicleService();
    sellVehicleService($service);
    $sale = Invoice::firstOrFail();
    Livewire::test(InvoiceEdit::class, ['invoice' => $sale])
        ->assertSet('invoiceItems.0.is_service', true)
        ->set('invoiceItems.0.quantity', 5)->set('invoiceItems.0.price', 14000)
        ->call('save')->assertHasNoErrors();
    expect((float) $sale->fresh()->net_total)->toBe(70000.0)
        ->and($service->fresh()->left_stock)->toBe(0);
    Livewire::test(InvoiceRefund::class, ['invoice' => $sale->fresh()])
        ->set('lines.0.quantity', 1)->call('save')->assertHasNoErrors();
    $refund = Invoice::where('invoice_type', 'return')->firstOrFail();
    expect($service->fresh()->left_stock)->toBe(0)
        ->and((float) $refund->items()->first()->unit_cost)->toBe(0.0);
    Livewire::test(InvoiceList::class)->set('invoiceIdToDelete', $refund->id)->call('deleteInvoiceConfirmed')->assertHasNoErrors();
    Livewire::test(InvoiceList::class)->set('invoiceIdToDelete', $sale->id)->call('deleteInvoiceConfirmed')->assertHasNoErrors();
    expect(Invoice::count())->toBe(0)->and($service->fresh()->left_stock)->toBe(0)->and(ItemLog::count())->toBe(0);
});

test('ordinary out of stock products cannot bypass stock checks by changing the line flag', function () {
    $product = Item::create(['name' => 'Brake Pad', 'code' => 'BP-01', 'input_date' => now(), 'quantity' => 0, 'left_stock' => 0, 'each_price' => 4500, 'total_cost_price' => 0]);
    Livewire::test(InvoiceCreate::class)->call('selectItem', 0, $product->id)
        ->set('invoiceItems.0.is_service', true)->set('invoiceItems.0.price', 7000)
        ->call('save')->assertHasErrors('invoiceItems.0.quantity');
    expect(Invoice::count())->toBe(0)->and($product->fresh()->left_stock)->toBe(0);
});

test('services cannot receive stock or purchase costs through purchase and import flows', function () {
    $service = makeVehicleService();
    $supplier = Supplier::create(['name' => 'Supplier']);
    Livewire::test(PurchaseCreate::class)->call('addItem', $service->id)->assertHasErrors('lines');
    expect(fn () => Purchasing::create([
        'supplier_id' => $supplier->id, 'purchase_date' => now()->toDateString(), 'due_date' => null, 'note' => null,
    ], [['item_id' => $service->id, 'quantity' => 2, 'unit_cost' => 1000]], 0, null))->toThrow(ValidationException::class);
    $import = new ItemImport([ItemImport::HEADINGS, ['Engine Tuning', 2, 1000, '', 'SVC-01', '']]);
    expect($import->check())->toBeFalse()->and(Purchase::count())->toBe(0);
    Stock::move($service->id, null, 10);
    Stock::setCost($service->id, null, 9999);
    expect($service->fresh()->left_stock)->toBe(0)->and((float) $service->fresh()->each_price)->toBe(0.0);
});

test('reference prices can be updated and cleared without rewriting historical manual sale prices', function () {
    $service = makeVehicleService();
    sellVehicleService($service);
    Livewire::test(Items::class)->call('edit', $service->id)
        ->assertSet('retail_price', '30000')->assertSet('wholesale_price', '20000')
        ->set('retail_price', 35000)->set('wholesale_price', 25000)->call('save')->assertHasNoErrors();
    Livewire::test(ItemHistory::class)->call('open', $service->id)
        ->assertSet('referencePrices.retail', 35000.0)->call('switchTab', 'sell')
        ->assertSet('rows.0.price', 12500.0);
    Livewire::test(Items::class)->call('edit', $service->id)
        ->set('retail_price', '')->set('wholesale_price', '')->call('save')->assertHasNoErrors();
    expect($service->fresh()->referencePrices())->toBe(['retail' => null, 'wholesale' => null]);
});

test('services are excluded from low stock warnings', function () {
    $service = makeVehicleService();
    $service->update(['low_stock_alert' => 5]);
    expect(Item::lowStock()->whereKey($service->id)->exists())->toBeFalse()
        ->and(Item::lowStockRows()['count'])->toBe(0);
});

test('stocked items cannot be changed into services and lose their stock', function () {
    $product = Item::create(['name' => 'Brake Pad', 'code' => 'BP-01', 'category_id' => $this->category->id, 'input_date' => now(), 'quantity' => 5, 'left_stock' => 5, 'each_price' => 4500, 'total_cost_price' => 22500]);
    Livewire::test(Items::class)->call('edit', $product->id)->set('is_service', true)
        ->call('save')->assertHasErrors('is_service');
    expect($product->fresh()->is_service)->toBeFalse()->and($product->fresh()->left_stock)->toBe(5);
});


test('products and services on the same sale only deduct product stock', function () {
    $service = makeVehicleService();
    $product = Item::create(['name' => 'Brake Pad', 'code' => 'BP-01', 'category_id' => $this->category->id, 'input_date' => now(), 'quantity' => 5, 'left_stock' => 5, 'each_price' => 4500, 'total_cost_price' => 22500]);
    Livewire::test(InvoiceCreate::class)->set('walk_in', true)
        ->call('selectItem', 0, $service->id)->set('invoiceItems.0.quantity', 10)->set('invoiceItems.0.price', 1000)
        ->call('addItem')->call('selectItem', 1, $product->id)
        ->set('invoiceItems.1.quantity', 2)->set('invoiceItems.1.price', 7000)
        ->call('save')->assertHasNoErrors();
    $sale = Invoice::firstOrFail();
    expect((float) $sale->net_total)->toBe(24000.0)
        ->and($product->fresh()->left_stock)->toBe(3)->and($service->fresh()->left_stock)->toBe(0)
        ->and((float) $sale->items()->where('item_id', $product->id)->value('unit_cost'))->toBe(4500.0)
        ->and((float) $sale->items()->where('item_id', $service->id)->value('unit_cost'))->toBe(0.0);
});
