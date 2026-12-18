<?php

use App\Livewire\Credit\PurchaseCreate;
use App\Livewire\InvoiceCreate;
use App\Livewire\InvoiceList;
use App\Livewire\ItemHistory;
use App\Livewire\ItemLogs;
use App\Models\Invoice;
use App\Models\Item;
use App\Models\ItemLog;
use App\Models\Purchase;
use App\Models\Role;
use App\Models\Supplier;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\User;
use App\Support\Purchasing;
use App\Support\Tenancy;
use Livewire\Livewire;

beforeEach(function () {
    $this->withoutVite();
    Role::firstOrCreate(['name' => 'admin']);
    $this->user = User::factory()->create(['tenant_id' => Tenant::factory()->create()->id]);
    $this->actingAs($this->user);
    $this->item = Item::create([
        'name' => 'Honda Brake Pad', 'code' => 'BP-01', 'input_date' => now(),
        'quantity' => 100, 'left_stock' => 100, 'each_price' => 4500, 'total_cost_price' => 450000,
    ]);
    $this->unit = Unit::create(['name' => 'Pcs']);
});

function historyStockEntry(Item $item, int $quantity = 2, ?string $rate = '185.125000'): ItemLog
{
    return ItemLog::create([
        'item_id' => $item->id, 'user_id' => auth()->id(), 'type' => 'in',
        'quantity' => $quantity, 'each_price' => 4500, 'total_cost_price' => $quantity * 4500,
        'baht_exchange_rate' => $rate,
    ]);
}

function historySaleEntry(Item $item, int $quantity = 2, float $price = 7000, string $type = 'sell')
{
    $invoice = Invoice::create([
        'invoice_number' => 'H-'.Illuminate\Support\Str::uuid(), 'invoice_type' => $type,
        'seller_id' => auth()->id(), 'received_date' => now()->toDateString(),
        'total_price' => $quantity * $price, 'net_total' => $quantity * $price,
    ]);
    return $invoice->items()->create([
        'item_id' => $item->id, 'unit_id' => test()->unit->id,
        'quantity' => $quantity, 'each_price' => $price, 'unit_cost' => 4500,
    ]);
}

test('each stock purchase stores its own rate and changing one leaves other rates intact', function () {
    $page = Livewire::test(ItemLogs::class, ['item' => $this->item]);
    $page->set('quantity', 2)->set('each_price', 4500)->set('baht_exchange_rate', '185.123456')
        ->call('save')->assertHasNoErrors()->assertSet('baht_exchange_rate', null);
    $first = ItemLog::latest('id')->firstOrFail();
    $page->set('quantity', 3)->set('each_price', 4600)->set('baht_exchange_rate', '190.5')
        ->call('save')->assertHasNoErrors();
    $second = ItemLog::latest('id')->firstOrFail();
    $page->call('edit', $first->id)->assertSet('baht_exchange_rate', '185.123456')
        ->set('baht_exchange_rate', '187.25')->call('save')->assertHasNoErrors();
    expect($first->fresh()->baht_exchange_rate)->toBe('187.250000')
        ->and($second->fresh()->baht_exchange_rate)->toBe('190.500000')
        ->and($this->item->fresh()->left_stock)->toBe(105)
        ->and((float) $this->item->fresh()->each_price)->toBe(4600.0);
});

test('rates are optional but must be positive and have at most six decimals', function () {
    $page = Livewire::test(ItemLogs::class, ['item' => $this->item]);
    foreach ([-1, 0, 'abc', '185.1234567'] as $rate) {
        $page->set('baht_exchange_rate', $rate)->call('save')->assertHasErrors('baht_exchange_rate');
    }
    expect(ItemLog::count())->toBe(0);
    $page->set('baht_exchange_rate', null)->call('save')->assertHasNoErrors();
    expect(ItemLog::firstOrFail()->baht_exchange_rate)->toBeNull();
});

test('stock out entries never store a purchase exchange rate', function () {
    Livewire::test(ItemLogs::class, ['item' => $this->item])->set('type', 'out')
        ->set('quantity', 2)->set('baht_exchange_rate', 185)->call('save')->assertHasNoErrors();
    expect(ItemLog::firstOrFail()->baht_exchange_rate)->toBeNull()
        ->and($this->item->fresh()->left_stock)->toBe(98);
});

test('supplier purchases copy their rate to each stock entry exactly once', function () {
    $supplier = Supplier::create(['name' => 'Thai Parts Supplier']);
    Livewire::test(PurchaseCreate::class)->set('supplier_id', $supplier->id)
        ->call('addItem', $this->item->id)->set('lines.0.quantity', 3)
        ->set('baht_exchange_rate', '185.75')->call('save')->assertHasNoErrors();
    $purchase = Purchase::firstOrFail();
    expect($purchase->baht_exchange_rate)->toBe('185.750000')
        ->and(ItemLog::count())->toBe(1)
        ->and(ItemLog::firstOrFail()->baht_exchange_rate)->toBe('185.750000');
    Livewire::test(ItemHistory::class)->dispatch('open-item-history', itemId: $this->item->id)->assertCount('rows', 1)
        ->assertSet('rows.0.quantity', 3)->assertSet('rows.0.price', 4500.0)
        ->assertSet('rows.0.baht_exchange_rate', '185.750000')
        ->assertSet('rows.0.supplier_name', 'Thai Parts Supplier')->assertSee('Thai Parts Supplier');
});

test('purchase history uses each purchases supplier and handles stock in without a supplier', function () {
    $first = Supplier::create(['name' => 'Bangkok Parts']);
    $second = Supplier::create(['name' => 'Yangon Parts']);
    foreach ([$first, $second] as $supplier) {
        Purchasing::create(['supplier_id' => $supplier->id, 'purchase_date' => now()->toDateString()],
            [['item_id' => $this->item->id, 'quantity' => 2, 'unit_cost' => 4500]], 0, null);
    }
    historyStockEntry($this->item);
    $page = Livewire::test(ItemHistory::class)->call('open', $this->item->id)
        ->assertSet('rows.0.supplier_name', null)
        ->assertSet('rows.1.supplier_name', 'Yangon Parts')
        ->assertSet('rows.2.supplier_name', 'Bangkok Parts')
        ->assertSee('Supplier')->assertSee('Bangkok Parts')->assertSee('Yangon Parts');
    historySaleEntry($this->item);
    $page->call('switchTab', 'sell')->assertSet('rows.0.supplier_name', null)
        ->assertDontSee('Bangkok Parts')->assertDontSee('Supplier');
});

test('purchase history is newest first uses unit costs and excludes stock out and other items', function () {
    $old = historyStockEntry($this->item, 4, null);
    $new = historyStockEntry($this->item, 7, '190.5');
    ItemLog::create(['item_id' => $this->item->id, 'user_id' => $this->user->id, 'type' => 'out', 'quantity' => 1, 'each_price' => 4500, 'total_cost_price' => 4500]);
    $other = Item::create(['name' => 'Oil', 'code' => 'OIL-01', 'input_date' => now(), 'quantity' => 1, 'left_stock' => 1, 'each_price' => 1000, 'total_cost_price' => 1000]);
    historyStockEntry($other);
    Livewire::test(ItemHistory::class)->call('open', $this->item->id)
        ->assertSet('itemName', 'Honda Brake Pad')->assertSet('tab', 'purchase')
        ->assertCount('rows', 2)->assertSet('rows.0.id', $new->id)
        ->assertSet('rows.0.quantity', 7)->assertSet('rows.0.price', 4500.0)
        ->assertSet('rows.1.id', $old->id)->assertSet('rows.1.baht_exchange_rate', null)
        ->assertSee('Honda Brake Pad')->assertSee('Buy price (per item)');
});

test('scrolling purchase history uses stable pages with no duplicates when new entries arrive', function () {
    for ($index = 1; $index <= 45; $index++) {
        historyStockEntry($this->item, $index);
    }
    $page = Livewire::test(ItemHistory::class)->call('open', $this->item->id)
        ->assertCount('rows', 20)->assertSet('hasMore', true);
    $firstIds = array_column($page->get('rows'), 'id');
    $inserted = historyStockEntry($this->item, 99);
    $page->call('loadMore')->assertCount('rows', 40)->call('loadMore')
        ->assertCount('rows', 45)->assertSet('hasMore', false)
        ->call('loadMore')->assertCount('rows', 45);
    $ids = array_column($page->get('rows'), 'id');
    expect($ids)->toBe(array_values(array_unique($ids)))
        ->and(array_slice($ids, 0, 20))->toBe($firstIds)
        ->and(in_array($inserted->id, $ids, true))->toBeFalse();
    $page->call('open', $this->item->id)->assertSet('rows.0.id', $inserted->id);
});

test('sell history comes from sales only with the price per item rather than the line total', function () {
    $old = historySaleEntry($this->item, 2, 7000);
    $new = historySaleEntry($this->item, 3, 7500);
    historySaleEntry($this->item, 1, 7500, 'return');
    $page = Livewire::test(ItemHistory::class)->call('open', $this->item->id)
        ->call('switchTab', 'sell')->assertCount('rows', 2)
        ->assertSet('rows.0.id', $new->id)->assertSet('rows.0.quantity', 3)
        ->assertSet('rows.0.price', 7500.0)->assertSet('rows.1.id', $old->id)
        ->assertSee('Sell price (per item)')->assertDontSee('Buy price (per item)');
    $page->call('switchTab', 'purchase')->assertCount('rows', 0)->assertSet('hasMore', false);
});

test('sell history also loads incrementally and switching tabs resets the cursor', function () {
    for ($index = 0; $index < 25; $index++) {
        historySaleEntry($this->item, 1, 7000 + $index);
    }
    historyStockEntry($this->item);
    $page = Livewire::test(ItemHistory::class)->call('open', $this->item->id)
        ->assertCount('rows', 1)->call('switchTab', 'sell')->assertCount('rows', 20)
        ->assertSet('hasMore', true)->call('loadMore')->assertCount('rows', 25)
        ->assertSet('hasMore', false)->call('switchTab', 'purchase')->assertCount('rows', 1)
        ->call('switchTab', 'sell')->assertCount('rows', 20);
    $page->call('close')->assertSet('historyItemId', null)->assertCount('rows', 0)
        ->call('loadMore')->assertCount('rows', 0);
});

test('another shops history cannot be opened and does not leak through item ids', function () {
    $otherTenant = Tenant::factory()->create();
    $other = Tenancy::runAs($otherTenant->id, function () {
        $item = Item::create(['name' => 'Secret Parts', 'code' => 'SECRET', 'input_date' => now(), 'quantity' => 1, 'left_stock' => 1, 'each_price' => 1, 'total_cost_price' => 1]);
        historyStockEntry($item);
        return $item;
    });
    expect(fn () => Livewire::test(ItemHistory::class)->call('open', $other->id))
        ->toThrow(\Illuminate\Database\Eloquent\ModelNotFoundException::class);
    Livewire::test(ItemHistory::class)->call('open', $this->item->id)->assertCount('rows', 0);
});

test('history cannot be requested without permission to create a sale', function () {
    $this->user->update(['role_id' => Role::firstOrCreate(['name' => 'viewer'])->id]);
    Livewire::test(ItemHistory::class)->call('open', $this->item->id)->assertForbidden();
});

test('history buttons appear on selected sale items and obsolete sales filters are absent', function () {
    Livewire::test(InvoiceCreate::class)->call('selectItem', 0, $this->item->id)
        ->assertSee('open-item-history', false)->assertSee('History');
    $page = Livewire::test(InvoiceList::class);
    foreach (['shop_id', 'township_id', 'order_status'] as $field) {
        $page->assertDontSee('wire:model.live="'.$field.'"', false);
    }
    $page->assertSee('wire:model.live="paymentStatus"', false)->assertSee('wire:model.live="startDate"', false);
});
