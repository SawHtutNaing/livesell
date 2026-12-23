<?php

use App\Livewire\Credit\PurchaseCreate;
use App\Livewire\InvoiceCreate;
use App\Livewire\InvoiceEdit;
use App\Livewire\InvoiceList;
use App\Livewire\InvoiceRefund;
use App\Models\Invoice;
use App\Models\Item;
use App\Models\ItemVariant;
use App\Models\ItemVariantPrice;
use App\Models\Role;
use App\Models\Shop;
use App\Models\Supplier;
use App\Models\Tenant;
use App\Models\Township;
use App\Models\Unit;
use App\Models\User;
use App\Support\Profit;
use Livewire\Livewire;

beforeEach(function () {
    $this->withoutVite();
    Role::firstOrCreate(['name' => 'admin']);
    $this->user = User::factory()->create(['tenant_id' => Tenant::factory()->create()->id]);
    $this->actingAs($this->user);

    $this->piece = Unit::create(['name' => 'ထည်']);
    $this->item = Item::create(['name' => 'Polo', 'code' => 'PO-1', 'input_date' => now(), 'quantity' => 0,
        'each_price' => 8000, 'total_cost_price' => 0, 'left_stock' => 0]);
    $this->item->units()->attach($this->piece->id, ['price' => 15000, 'tenant_id' => $this->user->tenant_id]);
    $this->item->forceFill(['has_variants' => true])->save();
    $this->m = ItemVariant::create(['item_id' => $this->item->id, 'size' => 'M', 'barcode' => '2100000000017', 'left_stock' => 5]);
    $this->xl = ItemVariant::create(['item_id' => $this->item->id, 'size' => 'XL', 'left_stock' => 2, 'cost_price' => 9000]);
    ItemVariantPrice::create(['item_variant_id' => $this->xl->id, 'unit_id' => $this->piece->id, 'price' => 17000]);
    \App\Support\Stock::syncItem($this->item);

    $this->shop = Shop::create(['name' => 'Main']);
    $this->township = Township::create(['name' => 'Bago']);
});

function invoiceForm()
{
    return Livewire::test(InvoiceCreate::class)->set('walk_in', false)
        ->set('buyer_name', 'Ma Hla')->set('buyer_phone', '0911')
        ->set('shop_id', test()->shop->id)->set('township_id', test()->township->id);
}

test('selling a size takes stock from that size, at its own price and cost', function () {
    invoiceForm()
        ->call('selectItem', 0, $this->item->id)
        ->call('selectVariant', 0, $this->xl->id)
        ->call('selectItemUnit', 0, $this->piece->id)
        ->assertSet('invoiceItems.0.price', 17000.0)
        ->set('invoiceItems.0.quantity', 2)
        ->call('save')->assertHasNoErrors();

    $line = Invoice::first()->items->first();
    expect($line->item_variant_id)->toBe($this->xl->id)
        ->and((float) $line->unit_cost)->toBe(9000.0)
        ->and($this->xl->fresh()->left_stock)->toBe(0)
        ->and($this->m->fresh()->left_stock)->toBe(5)
        ->and($this->item->fresh()->left_stock)->toBe(5)
        ->and(Profit::costOfGoodsSold(now()->startOfMonth(), now()->endOfMonth()))->toBe(18000.0);
});

test('a size must be picked, and its own stock is checked', function () {
    invoiceForm()->call('selectItem', 0, $this->item->id)->call('selectItemUnit', 0, $this->piece->id)
        ->call('save')->assertHasErrors('invoiceItems.0.item_variant_id');

    invoiceForm()->call('selectItem', 0, $this->item->id)->call('selectVariant', 0, $this->xl->id)
        ->call('selectItemUnit', 0, $this->piece->id)->set('invoiceItems.0.quantity', 3)
        ->call('save')->assertHasErrors('invoiceItems.0.quantity');   // only 2 XL

    expect(Invoice::count())->toBe(0);
});

test('scanning a size barcode adds that size', function () {
    invoiceForm()
        ->set('scanCode', '2100000000017')->call('scan')
        ->set('scanCode', '2100000000017')->call('scan')
        ->assertSet('invoiceItems.0.item_variant_id', $this->m->id)
        ->assertSet('invoiceItems.0.quantity', 2)
        ->call('save')->assertHasNoErrors();

    expect($this->m->fresh()->left_stock)->toBe(3);
});

test('scanning a new size on edit uses its retail price and preserves manual changes on rescan', function () {
    $wholesale = Unit::create(['name' => 'လက်ကား']);
    $this->item->units()->attach($wholesale->id, ['price' => 12000, 'tenant_id' => $this->user->tenant_id]);
    $this->xl->update(['barcode' => 'XL-CODE']);
    invoiceForm()->set('scanCode', '2100000000017')->call('scan')->call('save')->assertHasNoErrors();

    Livewire::test(InvoiceEdit::class, ['invoice' => Invoice::firstOrFail()])
        ->set('scanCode', 'XL-CODE')->call('scan')
        ->assertSet('invoiceItems.1.item_variant_id', $this->xl->id)
        ->assertSet('invoiceItems.1.unit_id', $this->piece->id)
        ->assertSet('invoiceItems.1.price', 17000.0)
        ->set('invoiceItems.1.price', 16500)
        ->set('scanCode', 'XL-CODE')->call('scan')
        ->assertSet('invoiceItems.1.quantity', 2)->assertSet('invoiceItems.1.price', 16500)
        ->set('scanCode', 'XL-CODE')->call('scan')->assertHasErrors('scanCode')
        ->call('save')->assertHasNoErrors();

    expect($this->xl->fresh()->left_stock)->toBe(0)->and($this->m->fresh()->left_stock)->toBe(4);
});

test('editing moves stock between sizes; refunds and deletes go back to the same size', function () {
    invoiceForm()->call('selectItem', 0, $this->item->id)->call('selectVariant', 0, $this->m->id)
        ->call('selectItemUnit', 0, $this->piece->id)->set('invoiceItems.0.quantity', 2)->call('save');
    $sale = Invoice::first();
    expect($this->m->fresh()->left_stock)->toBe(3);

    // Change M → XL
    Livewire::test(InvoiceEdit::class, ['invoice' => $sale])
        ->call('selectVariant', 0, $this->xl->id)->set('invoiceItems.0.quantity', 1)
        ->call('save')->assertHasNoErrors();
    expect($this->m->fresh()->left_stock)->toBe(5)->and($this->xl->fresh()->left_stock)->toBe(1)
        ->and($sale->items()->count())->toBe(1);

    Livewire::test(InvoiceRefund::class, ['invoice' => $sale->fresh()])
        ->set('lines.0.quantity', 1)->call('save')->assertHasNoErrors();
    expect($this->xl->fresh()->left_stock)->toBe(2);

    $refund = Invoice::where('invoice_type', 'return')->first();
    Livewire::test(InvoiceList::class)->set('invoiceIdToDelete', $refund->id)->call('deleteInvoiceConfirmed');
    Livewire::test(InvoiceList::class)->set('invoiceIdToDelete', $sale->id)->call('deleteInvoiceConfirmed');
    expect($this->xl->fresh()->left_stock)->toBe(2)->and($this->item->fresh()->left_stock)->toBe(7);
});

test('buying a size adds to that size and sets its cost', function () {
    $supplier = Supplier::create(['name' => 'Mandalay']);
    Livewire::test(PurchaseCreate::class)
        ->set('supplier_id', $supplier->id)
        ->call('addItem', $this->item->id)
        ->call('save')->assertHasErrors('lines.0.item_variant_id');

    Livewire::test(PurchaseCreate::class)
        ->set('supplier_id', $supplier->id)
        ->call('addItem', $this->item->id)
        ->call('setLineVariant', 0, $this->m->id)
        ->set('lines.0.quantity', 10)->set('lines.0.unit_cost', 7500)
        ->call('save')->assertHasNoErrors();

    expect($this->m->fresh()->left_stock)->toBe(15)
        ->and((float) $this->m->fresh()->cost_price)->toBe(7500.0)
        ->and((float) $this->item->fresh()->each_price)->toBe(8000.0)   // the item's own cost is not changed
        ->and($this->item->fresh()->left_stock)->toBe(17);
});

test('the receipt shows the size with the item name', function () {
    invoiceForm()->call('selectItem', 0, $this->item->id)->call('selectVariant', 0, $this->m->id)
        ->call('selectItemUnit', 0, $this->piece->id)->call('save');

    Livewire::test(InvoiceList::class)->call('prepareInvoicePrint', Invoice::first()->id)
        ->assertDispatched('invoice-data-ready', fn ($name, $params) => $params[0]['items'][0]['name'] === 'Polo (M)');
});

test('stickers get a line per size with its own barcode and price', function () {
    Livewire::test(\App\Livewire\Labels::class)
        ->call('pick', $this->item->id)
        ->assertCount('lines', 2)
        ->call('generateMissing');

    $sheet = Livewire::test(\App\Livewire\Labels::class)->call('pick', $this->item->id)->instance()->sheet();
    $xl = collect($sheet['labels'])->firstWhere('variant', 'XL');
    expect($xl['price'])->toBe(17000.0)
        ->and($xl['barcode'])->toBe($this->xl->fresh()->barcode)
        ->and(collect($sheet['labels'])->firstWhere('variant', 'M')['barcode'])->toBe('2100000000017');
});

test('a size running low shows on the dashboard', function () {
    $this->xl->update(['low_stock_alert' => 3]);   // XL has 2

    expect(Item::lowStock()->pluck('id')->all())->toBe([$this->item->id]);
    Livewire::test(\App\Livewire\Dashboard::class)->assertViewHas('lowStockCount', 1)->assertSee('Polo (XL)');
});

test('selling: retail price is picked by itself, wholesale can be chosen, per size', function () {
    $wholesale = Unit::create(['name' => 'လက်ကား']);
    $this->item->units()->attach($wholesale->id, ['price' => 12000, 'tenant_id' => $this->user->tenant_id]);
    ItemVariantPrice::create(['item_variant_id' => $this->xl->id, 'unit_id' => $wholesale->id, 'price' => 14000]);

    $page = invoiceForm()->call('selectItem', 0, $this->item->id)->call('selectVariant', 0, $this->xl->id);
    expect($page->get('invoiceItems.0.unit_id'))->toBe($this->piece->id)          // retail (the shop's first unit)
        ->and((float) $page->get('invoiceItems.0.price'))->toBe(17000.0)
        ->and(collect($page->get('invoiceItems.0.availableUnits'))->pluck('price', 'unit_name')->all())
        ->toBe(['Retail price' => 17000.0, 'Wholesale price' => 14000.0]);

    $page->call('selectItemUnit', 0, $wholesale->id);
    expect((float) $page->get('invoiceItems.0.price'))->toBe(14000.0);

    // another size keeps wholesale, at that size's price (M has none: the item's wholesale)
    $page->call('selectVariant', 0, $this->m->id);
    expect((float) $page->get('invoiceItems.0.price'))->toBe(12000.0);
});

test('the sizes page shows retail and wholesale columns', function () {
    Livewire::test(\App\Livewire\ItemVariants::class, ['item' => $this->item])
        ->assertSee('Retail price')->assertSee('Wholesale price');
});

test('empty item rows are left out when saving; no item at all gives one clear message', function () {
    // only empty rows
    invoiceForm()->call('addItem')->call('addItem')->call('save')
        ->assertHasErrors(['invoiceItems'])->assertHasNoErrors(['invoiceItems.1.item_id', 'invoiceItems.2.item_id']);
    expect(\App\Models\Invoice::count())->toBe(0);

    // an item in the middle row, empty rows around it
    $page = invoiceForm()->call('addItem')->call('addItem')
        ->call('selectItem', 1, $this->item->id)->call('selectVariant', 1, $this->xl->id)
        ->call('save')->assertHasNoErrors();
    $invoice = \App\Models\Invoice::with('items')->first();
    expect($invoice->items)->toHaveCount(1)->and($invoice->items[0]->item_variant_id)->toBe($this->xl->id);
});

test('line errors name the field, not invoiceItems.0.item_variant_id', function () {
    invoiceForm()->call('selectItem', 0, $this->item->id)->call('save')
        ->assertHasErrors(['invoiceItems.0.item_variant_id']);
    app()->setLocale('my');
    $errors = invoiceForm()->call('selectItem', 0, $this->item->id)->set('invoiceItems.0.quantity', '')->call('save')->errors();
    expect(implode(' ', $errors->all()))->not->toContain('invoiceItems');
});
