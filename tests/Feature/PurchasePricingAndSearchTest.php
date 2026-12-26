<?php

use App\Exports\ItemsExport;
use App\Livewire\Credit\PurchaseCreate;
use App\Livewire\InvoiceCreate;
use App\Livewire\Items;
use App\Livewire\RolePermissions;
use App\Models\Category;
use App\Models\Invoice;
use App\Models\Item;
use App\Models\ItemVariant;
use App\Models\Purchase;
use App\Models\Role;
use App\Models\Supplier;
use App\Models\User;
use App\Support\ItemSizes;
use App\Support\Purchasing;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

beforeEach(function () {
    $this->withoutVite();
    $this->actingAs(User::factory()->create());
    $this->category = Category::create(['name' => 'Brake systems']);
    $this->item = Item::create([
        'name' => 'Front pad', 'code' => 'FP-01', 'category_id' => $this->category->id,
        'input_date' => today(), 'quantity' => 0, 'each_price' => 0, 'total_cost_price' => 0, 'left_stock' => 0,
    ]);
});

test('each priced purchase supplies the next sale without repricing sales or changing purchase totals', function () {
    $item = $this->item;
    Livewire::test(PurchaseCreate::class)->set('unknown_supplier', true)
        ->set('scanCode', $item->code)->call('scan')->assertSet('lines.0.current_price', null)
        ->set('lines.0.unit_cost', 1000)->set('lines.0.sell_price', '1500.25')
        ->set('scanCode', $item->code)->call('scan')->assertCount('lines', 1)
        ->assertSet('lines.0.quantity', 2)->assertSet('lines.0.sell_price', '1500.25')
        ->call('save')->assertHasNoErrors();
    expect((float) Purchase::sole()->total)->toBe(2000.0)->and(Purchase::sole()->balance())->toBe(0.0);
    Livewire::test(InvoiceCreate::class)->set('walk_in', true)->call('selectItem', 0, $item->id)
        ->assertSet('invoiceItems.0.price', 1500.25)->call('save')->assertHasNoErrors();

    $supplier = Supplier::create(['name' => 'Motor parts']);
    ItemSizes::setUnitPrice($item, ItemSizes::priceUnits(true)->firstWhere('level', 'wholesale')->id, 1350);
    Livewire::test(PurchaseCreate::class)->set('supplier_id', $supplier->id)
        ->call('addItem', $item->id)->assertSet('lines.0.current_price', 1500.25)
        ->set('lines.0.unit_cost', 1200)->set('paid_now', 500)->set('lines.0.sell_price', '1700')
        ->call('save')->assertHasNoErrors();
    expect(Purchase::latest('id')->first()->balance())->toBe(700.0)
        ->and($item->fresh()->referencePrices())->toBe(['retail' => 1700.0, 'wholesale' => 1350.0])
        ->and((float) Invoice::sole()->items()->sole()->each_price)->toBe(1500.25);
    Livewire::test(InvoiceCreate::class)->set('scanCode', $item->code)->call('scan')
        ->assertSet('invoiceItems.0.price', 1700.0);
});

test('blank keeps the latest price even during concurrent edits and explicit zero is respected', function () {
    $unit = ItemSizes::priceUnits(true)->firstWhere('level', 'retail');
    ItemSizes::setUnitPrice($this->item, $unit->id, 3100);
    $form = Livewire::test(PurchaseCreate::class)->set('unknown_supplier', true)
        ->call('addItem', $this->item->id)->assertSet('lines.0.current_price', 3100.0)
        ->set('lines.0.unit_cost', 1000)->set('lines.0.sell_price', '');
    ItemSizes::setUnitPrice($this->item, $unit->id, 3300);
    $form->call('save')->assertHasNoErrors();
    expect($this->item->fresh()->referencePrices()['retail'])->toBe(3300.0);
    Livewire::test(PurchaseCreate::class)->set('unknown_supplier', true)
        ->call('addItem', $this->item->id)->set('lines.0.sell_price', '0')->call('save')->assertHasNoErrors();
    expect($this->item->fresh()->referencePrices()['retail'])->toBe(0.0);
});

test('invalid prices prevent stock, cost, payment and price writes', function (string $amount) {
    Livewire::test(PurchaseCreate::class)->set('unknown_supplier', true)->call('addItem', $this->item->id)
        ->set('lines.0.unit_cost', 900)->set('lines.0.sell_price', $amount)
        ->call('save')->assertHasErrors('lines.0.sell_price');
    expect(Purchase::count())->toBe(0)->and($this->item->fresh()->left_stock)->toBe(0)
        ->and($this->item->fresh()->referencePrices()['retail'])->toBeNull();
})->with(['-1', '1.555', '100000000', 'abc']);

test('switching a size clears an unsaved price and only the purchased size gets the new price', function () {
    $item = $this->item;
    $item->forceFill(['has_variants' => true])->save();
    $small = ItemVariant::create(['item_id' => $item->id, 'size' => 'S', 'left_stock' => 0]);
    $large = ItemVariant::create(['item_id' => $item->id, 'size' => 'L', 'left_stock' => 0]);
    $unit = ItemSizes::priceUnits(true)->firstWhere('level', 'retail');
    ItemSizes::setUnitPrice($item, $unit->id, 1200);
    Livewire::test(PurchaseCreate::class)->set('unknown_supplier', true)->call('addItem', $item->id)
        ->call('setLineVariant', 0, $small->id)->set('lines.0.sell_price', '1800')
        ->call('setLineVariant', 0, $large->id)->assertSet('lines.0.sell_price', null)
        ->set('lines.0.sell_price', '2100')->set('lines.0.unit_cost', 700)->call('save')->assertHasNoErrors();
    expect($large->fresh()->priceFor($unit->id))->toBe(2100.0)->and($small->fresh()->priceFor($unit->id))->toBe(1200.0);
});

test('conflicting prices on duplicate lines roll back the whole purchase', function () {
    $line = ['item_id' => $this->item->id, 'unit_cost' => 100, 'quantity' => 1];
    expect(fn () => Purchasing::create(['purchase_date' => today()->toDateString()],
        [$line + ['sell_price' => 180], $line + ['sell_price' => 190]], 0, null))
        ->toThrow(ValidationException::class);
    expect(Purchase::count())->toBe(0)->and($this->item->fresh()->left_stock)->toBe(0)
        ->and($this->item->fresh()->referencePrices()['retail'])->toBeNull();
});

test('permission to buy without item editing still permits purchases but blocks submitted price changes', function () {
    $role = Role::firstOrCreate(['name' => 'staff']);
    Livewire::test(RolePermissions::class)->set('grid.staff.purchases.list', true)
        ->set('grid.staff.purchases.create', true)->call('save')->assertHasNoErrors();
    $this->actingAs(User::factory()->create(['tenant_id' => auth()->user()->tenant_id, 'role_id' => $role->id]));
    Livewire::test(PurchaseCreate::class)->set('unknown_supplier', true)->call('addItem', $this->item->id)
        ->assertDontSee('lines.0.sell_price')->set('lines.0.sell_price', '1800')->call('save')->assertForbidden();
    Livewire::test(PurchaseCreate::class)->set('unknown_supplier', true)->call('addItem', $this->item->id)
        ->set('lines.0.unit_cost', 900)->call('save')->assertHasNoErrors();
    expect(Purchase::count())->toBe(1)->and($this->item->fresh()->referencePrices()['retail'])->toBeNull();
});

test('category text, category selection and supplier combine and reset the mobile list and Excel export', function () {
    $other = Category::create(['name' => 'Engine']);
    $supplier = Supplier::create(['name' => 'Supplier One']);
    for ($i = 1; $i <= 11; $i++) {
        $part = $this->item->replicate();
        $part->fill(['code' => "PN-$i", 'name' => "Part $i", 'category_id' => $other->id, 'supplier_id' => $supplier->id]);
        $part->save();
    }
    Livewire::test(Items::class)->assertSee('item-pager')->assertSee('cc-pager-current')
        ->call('gotoPage', 2)->assertSet('paginators.page', 2)
        ->set('search', ' Brake sys ')->assertSet('paginators.page', 1)
        ->assertViewHas('items', fn ($items) => $items->total() === 1 && $items->first()->is($this->item))
        ->set('supplierFilter', 'known')->assertViewHas('items', fn ($items) => $items->total() === 0)
        ->set('search', '')->call('gotoPage', 2)->set('categoryFilter', $this->category->id)
        ->assertSet('paginators.page', 1)->set('supplierFilter', 'unknown')
        ->assertViewHas('items', fn ($items) => $items->total() === 1 && $items->first()->is($this->item))
        ->set('categoryFilter', '')->set('supplierFilter', 'known')->call('gotoPage', 2)
        ->call('delete', $part->id)->call('deleteConfirmed')
        ->assertSet('paginators.page', 1)->assertViewHas('items', fn ($items) => $items->count() === 10);
    $export = new ItemsExport('systems', null, null, false, 'unknown', $this->category->id);
    expect($export->collection()->pluck('ID')->all())->toBe([$this->item->id]);
});

test('category suggestions include unstocked parts for buying and only in-stock parts for selling', function () {
    Livewire::test(PurchaseCreate::class)->set('search', 'systems')->assertSet('searchResults.0.id', $this->item->id);
    Livewire::test(InvoiceCreate::class)->set('invoiceItems.0.search', 'systems')->assertCount('invoiceItems.0.searchResults', 0);
    Purchasing::create(['purchase_date' => today()->toDateString()], [
        ['item_id' => $this->item->id, 'unit_cost' => 500, 'quantity' => 2],
    ], 0, null);
    Livewire::test(InvoiceCreate::class)->set('invoiceItems.0.search', 'systems')
        ->assertSet('invoiceItems.0.searchResults.0.id', $this->item->id);
});
