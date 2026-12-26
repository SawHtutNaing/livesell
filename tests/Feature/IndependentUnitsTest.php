<?php

use App\Livewire\{InvoiceCreate, InvoiceEdit, InvoiceRefund, InvoiceList, Items, ItemLogs, Labels, Dashboard};
use App\Livewire\Reports\{InventoryReport, DeadStockReport};
use App\Models\{Item, ItemUnit, ItemLog, Invoice, Role, Tenant, User, Shop, Township, Category, Owner};
use App\Support\{Stock, ItemImport, Profit, Tenancy};
use Livewire\Livewire;

beforeEach(function () {
    $this->withoutVite();
    Role::firstOrCreate(['name' => 'admin']);
    $this->user = User::factory()->create(['tenant_id' => Tenant::factory()->create()->id]);
    $this->actingAs($this->user);
    $this->item = Item::create(['name' => 'Book', 'code' => 'B1', 'barcode' => '1234567', 'input_date' => now()->subDays(100),
        'quantity' => 0, 'left_stock' => 0, 'each_price' => 0, 'total_cost_price' => 0]);
    $this->pcs = $this->item->unitPrices()->whereHas('unit', fn ($q) => $q->where('name', 'Pcs'))->first();
    $this->dozen = $this->item->unitPrices()->whereHas('unit', fn ($q) => $q->where('name', 'Dz'))->first();
    $this->pcs->update(['left_stock' => 4, 'quantity' => 4, 'price' => 2000, 'medium_price' => 1800, 'wholesale_price' => 1600, 'cost_price' => 1000]);
    $this->dozen->update(['left_stock' => 12, 'quantity' => 12, 'price' => 22000, 'medium_price' => 21000, 'wholesale_price' => 20000, 'cost_price' => 12000]);
    Stock::syncItem($this->item);
    $this->shop = Shop::create(['name' => 'Main', 'phone' => '09', 'address' => 'Yangon']);
    $this->township = Township::create(['name' => 'Bago']);
});

function unitSale(array $lines)
{
    $test = Livewire::test(InvoiceCreate::class)->set('buyer_name', 'Buyer')->set('buyer_phone', '099999')
        ->set('shop_id', test()->shop->id)->set('township_id', test()->township->id);
    foreach ($lines as $i => [$row, $quantity, $level]) {
        if ($i) { $test->call('addItem'); }
        $test->call('selectItem', $i, test()->item->id)->call('selectItemUnit', $i, $row->unit_id)
            ->call('selectPriceLevel', $i, $level)->set("invoiceItems.$i.quantity", $quantity);
    }
    return $test->call('save');
}

test('one item can sell by dozen at wholesale and by piece at medium price', function () {
    unitSale([[$this->dozen, 2, 'wholesale'], [$this->pcs, 3, 'medium']])->assertHasNoErrors();
    expect($this->dozen->fresh()->left_stock)->toBe(10)->and($this->pcs->fresh()->left_stock)->toBe(1);
    $invoice = Invoice::first();
    expect($invoice->items()->count())->toBe(2)->and((float) $invoice->net_total)->toBe(45400.0);
    expect($invoice->items()->pluck('unit_id')->unique())->toHaveCount(2);
    expect(Profit::costOfGoodsSold(now()->startOfMonth(), now()->endOfMonth()))->toBe(27000.0);
});

test('scanning opens an item line and leaves unit selection to the employee', function () {
    Livewire::test(InvoiceCreate::class)->set('scanCode', '1234567')->call('scan')
        ->assertSet('invoiceItems.0.item_id', $this->item->id)->assertSet('invoiceItems.0.unit_id', null)
        ->call('selectItemUnit', 0, $this->dozen->unit_id)
        ->set('scanCode', '1234567')->call('scan')->assertSet('invoiceItems.1.unit_id', null)
        ->call('selectItemUnit', 1, $this->pcs->unit_id)->assertSet('invoiceItems.1.price', 2000.0);
});

test('multiple rows of the same unit share a stock limit and all roll back on failure', function () {
    unitSale([[$this->pcs, 3, 'retail'], [$this->pcs, 2, 'medium']])->assertHasErrors('invoiceItems.0.quantity');
    expect(Invoice::count())->toBe(0)->and($this->pcs->fresh()->left_stock)->toBe(4);
});

test('editing retains both units and changes their stock separately', function () {
    unitSale([[$this->dozen, 2, 'retail'], [$this->pcs, 1, 'retail']])->assertHasNoErrors();
    $invoice = Invoice::first();
    Livewire::test(InvoiceEdit::class, ['invoice' => $invoice])->set('invoiceItems.0.quantity', 3)
        ->set('invoiceItems.1.quantity', 2)->call('save')->assertHasNoErrors();
    expect($invoice->items()->count())->toBe(2)->and($this->dozen->fresh()->left_stock)->toBe(9)->and($this->pcs->fresh()->left_stock)->toBe(2);
    Livewire::test(InvoiceEdit::class, ['invoice' => $invoice->fresh()])->set('invoiceItems.1.quantity', 50)->call('save')->assertHasErrors();
    expect($this->pcs->fresh()->left_stock)->toBe(2)->and($this->dozen->fresh()->left_stock)->toBe(9);
});

test('refund returns only the chosen unit and keeps its original cost', function () {
    unitSale([[$this->dozen, 2, 'retail'], [$this->pcs, 2, 'retail']]);
    $invoice = Invoice::first();
    Livewire::test(InvoiceRefund::class, ['invoice' => $invoice])->set('lines.0.quantity', 1)->call('save')->assertHasNoErrors();
    expect($this->dozen->fresh()->left_stock)->toBe(11)->and($this->pcs->fresh()->left_stock)->toBe(2);
});

test('inventory and dead stock show separate unit rows and separate quantities', function () {
    Livewire::test(InventoryReport::class)->assertSee('Book / Pcs')->assertSee('Book / Dz')
        ->assertViewHas('totalAmount', 148000.0)->assertViewHas('totalQuantity', ['Pcs' => 4, 'Dz' => 12]);
    Livewire::test(DeadStockReport::class)->assertSee('Book / Pcs')->assertSee('Book / Dz');
    unitSale([[$this->pcs, 1, 'retail']]);
    Livewire::test(DeadStockReport::class)->assertDontSee('Book / Pcs')->assertSee('Book / Dz');
});

test('stock log edits only change their own physical unit', function () {
    Livewire::test(ItemLogs::class, ['item' => $this->item])->set('unit_id', $this->pcs->unit_id)
        ->set('quantity', 2)->set('each_price', 1500)->call('save')->assertHasNoErrors();
    expect($this->pcs->fresh()->left_stock)->toBe(6)->and((float) $this->pcs->fresh()->cost_price)->toBe(1500.0)->and($this->dozen->fresh()->left_stock)->toBe(12);
});

test('the item form edits separate unit prices and quantities', function () {
    $category = Category::create(['name' => 'Books']); $owner = Owner::create(['name' => 'Shop']);
    Livewire::test(ItemForm::class, ['item' => $this->item->id])->set('category_id', $category->id)->set('owner_id_form', $owner->id)
        ->set('stockUnits.Pcs.stock', 9)->set('stockUnits.Dz.cost', 11000)->set('stockUnits.Dz.wholesale', 19000)
        ->call('save')->assertHasNoErrors();
    expect($this->pcs->fresh()->left_stock)->toBe(9)->and($this->dozen->fresh()->left_stock)->toBe(12)
        ->and((float) $this->dozen->fresh()->wholesale_price)->toBe(19000.0);
});

test('the excel sample imports both units and validates the entire file before writing', function () {
    $import = new ItemImport(ItemImport::sample()); expect($import->check())->toBeTrue(); $import->save();
    expect($this->pcs->fresh()->left_stock)->toBe(8)->and($this->dozen->fresh()->left_stock)->toBe(24);
    $bad = new ItemImport([ItemImport::HEADINGS, ['Other', 'Pcs', 1, 10, 20], ['Other', 'Pcs', 1, 10, 20]]);
    expect($bad->check())->toBeFalse()->and(Item::where('name', 'Other')->exists())->toBeFalse();
});

test('each tenant gets its own units and cannot sell another shops item', function () {
    $other = Tenancy::runAs(Tenant::factory()->create()->id, fn () => Item::create(['name' => 'Other', 'code' => 'B1', 'input_date' => now(), 'quantity' => 2, 'left_stock' => 2, 'each_price' => 100, 'total_cost_price' => 200]));
    expect(ItemUnit::where('item_id', $other->id)->count())->toBe(0);
    Livewire::test(InvoiceCreate::class)->call('selectItem', 0, $other->id)->assertSet('invoiceItems.0.item_id', null);
});

test('dashboard omits targets and credit cards', function () {
    Livewire::test(Dashboard::class)->assertDontSee('This Month Target')->assertDontSee('To receive')->assertDontSee('To pay');
});

test('conversion moves every shops old size stock into Pcs at weighted cost and can be retried', function () {
    $db = \Illuminate\Support\Facades\DB::class;
    $migration = require database_path('migrations/2026_11_23_000001_add_independent_item_units.php');
    foreach ([$this->user->tenant_id, Tenant::factory()->create()->id] as $tenantId) {
        $itemId = $db::table('items')->insertGetId(['tenant_id' => $tenantId, 'name' => 'Legacy', 'code' => 'LEGACY',
            'input_date' => now(), 'quantity' => 8, 'left_stock' => 8, 'each_price' => 100, 'total_cost_price' => 800,
            'has_variants' => true, 'unit_stock_migrated' => false, 'created_at' => now(), 'updated_at' => now()]);
        $oldUnit = $db::table('units')->insertGetId(['tenant_id' => $tenantId, 'name' => 'လက်လီ']);
        $db::table('item_unit')->insert(['tenant_id' => $tenantId, 'item_id' => $itemId, 'unit_id' => $oldUnit, 'price' => 300]);
        $db::table('item_variants')->insert([
            ['tenant_id' => $tenantId, 'item_id' => $itemId, 'option_key' => 's|', 'size' => 'S', 'left_stock' => 3, 'cost_price' => 100],
            ['tenant_id' => $tenantId, 'item_id' => $itemId, 'option_key' => 'm|', 'size' => 'M', 'left_stock' => 5, 'cost_price' => 180],
        ]);
    }
    $migration->up();
    $rows = $db::table('item_unit')->join('items', 'items.id', '=', 'item_unit.item_id')->join('units', 'units.id', '=', 'item_unit.unit_id')
        ->where('items.code', 'LEGACY')->select('units.name', 'item_unit.*')->get();
    expect($rows)->toHaveCount(4);
    foreach ($rows->where('name', 'Pcs') as $row) {
        expect((int) $row->left_stock)->toBe(8)->and((float) $row->cost_price)->toBe(150.0)->and((float) $row->price)->toBe(300.0);
    }
    foreach ($rows->where('name', 'Dozen') as $row) { expect((int) $row->left_stock)->toBe(0); }
    $migration->up();
    expect($db::table('item_unit')->whereIn('item_id', $rows->pluck('item_id'))->sum('left_stock'))->toBe(16);
});

test('saving prices after another employee sold stock preserves that sale', function () {
    $category = Category::create(['name' => 'Books']); $owner = Owner::create(['name' => 'Shop']);
    $form = Livewire::test(ItemForm::class, ['item' => $this->item->id])->set('category_id', $category->id)->set('owner_id_form', $owner->id);
    Stock::move($this->item->id, $this->pcs->unit_id, -2);
    $form->set('stockUnits.Pcs.retail', 2500)->call('save')->assertHasNoErrors();
    expect($this->pcs->fresh()->left_stock)->toBe(2)->and((float) $this->pcs->fresh()->price)->toBe(2500.0);
});



test('deleting an invoice reverses each units own quantity', function () {
    unitSale([[$this->dozen, 2, 'retail'], [$this->pcs, 3, 'retail']]);
    $invoice = Invoice::first();
    Livewire::test(InvoiceList::class)->set('invoiceIdToDelete', $invoice->id)->call('deleteInvoiceConfirmed')->assertHasNoErrors();
    expect($this->dozen->fresh()->left_stock)->toBe(12)->and($this->pcs->fresh()->left_stock)->toBe(4);
});

test('sales rankings retain each unit instead of mixing dozens with pieces', function () {
    unitSale([[$this->dozen, 2, 'retail'], [$this->pcs, 3, 'retail']]);
    Livewire::test(\App\Livewire\Reports\TopSellReport::class)->assertSee('Book / Pcs')->assertSee('Book / Dz')
        ->assertViewHas('topSellingItems', fn ($rows) => $rows->count() === 2);
});

test('special prices are per unit and saved prices survive edits, printing and refunds', function () {
    $this->pcs->update(['special_price' => 1450.50]);
    $this->dozen->update(['special_price' => 17500]);
    unitSale([[$this->pcs, 2, 'special'], [$this->dozen, 1, 'special']])->assertHasNoErrors();
    $invoice = Invoice::firstOrFail();
    expect((float) $invoice->net_total)->toBe(20401.0)
        ->and($invoice->items->pluck('price_level')->all())->toBe(['special', 'special']);
    $this->pcs->update(['special_price' => 1500]);
    Livewire::test(InvoiceEdit::class, ['invoice' => $invoice])
        ->assertSee('value="special"', false)->assertSet('invoiceItems.0.price_level', 'special')
        ->assertSet('invoiceItems.0.price', 1450.5)
        ->call('selectPriceLevel', 1, 'medium')->assertSet('invoiceItems.1.price', 21000.0)
        ->call('selectPriceLevel', 1, 'special')->assertSet('invoiceItems.1.price', 17500.0)
        ->call('save')->assertHasNoErrors();
    $invoice->refresh();
    $this->get(route('invoices.print', $invoice))->assertOk()
        ->assertViewHas('receipt', fn ($receipt) => (float) $receipt['items'][0]['price'] === 1450.5
            && (float) $receipt['total'] === 20401.0);
    Livewire::test(InvoiceRefund::class, ['invoice' => $invoice])
        ->set('lines.0.quantity', 1)->call('save')->assertHasNoErrors();
    $refund = Invoice::where('invoice_type', 'return')->firstOrFail()->items()->firstOrFail();
    expect($refund->price_level)->toBe('special')->and((float) $refund->each_price)->toBe(1450.5)
        ->and($this->pcs->fresh()->left_stock)->toBe(3)->and($this->dozen->fresh()->left_stock)->toBe(11);
});

test('a missing special price cannot produce a free sale or use the other units price', function () {
    $this->dozen->update(['special_price' => 17500]);
    unitSale([[$this->pcs, 1, 'special']])->assertHasErrors('invoiceItems.0.unit_id');
    expect(Invoice::count())->toBe(0)->and($this->pcs->fresh()->left_stock)->toBe(4);
});
