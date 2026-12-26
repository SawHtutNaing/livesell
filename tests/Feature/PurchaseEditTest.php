<?php

use App\Livewire\Credit\PurchaseEdit;
use App\Models\Item;
use App\Models\ItemLog;
use App\Models\User;
use App\Support\Purchasing;
use Livewire\Livewire;

beforeEach(function () {
    $this->withoutVite();
    $this->actingAs(User::factory()->create());
    $this->item = Item::create(['name' => 'Pad', 'code' => 'ABC', 'input_date' => today(),
        'quantity' => 0, 'left_stock' => 0, 'each_price' => 0, 'total_cost_price' => 0]);
    $this->header = ['purchase_date' => today()->toDateString(), 'supplier_id' => null];
    $this->row = ['item_id' => $this->item->id, 'quantity' => 15, 'unit_cost' => 102000];
    $this->po = Purchasing::create($this->header, [$this->row], 1530000, null);
    $this->line = $this->po->items()->sole();
    $this->key = 'lines.'.$this->line->id;
});

test('purchase and log links open the same correction and preserve ids', function () {
    $url = route('purchases.edit', $this->po);
    $this->get(route('purchases.index'))->assertOk()->assertSee($url);
    $this->get(route('items.logs', $this->item))->assertOk()->assertSee($url);
    $this->get($url)->assertOk();
    Livewire::test(PurchaseEdit::class, ['purchase' => $this->po])
        ->set($this->key.'.quantity', 12)->set($this->key.'.unit_cost', 100000)
        ->call('save')->assertHasErrors('purchase')
        ->set('adjustPayment', true)->call('save')->assertHasNoErrors()->assertRedirect(route('purchases.index'));
    expect($this->item->fresh()->left_stock)->toBe(12)
        ->and((float) $this->item->fresh()->each_price)->toBe(100000.0)
        ->and(ItemLog::sole()->id)->toBe($this->line->item_log_id)
        ->and((float) ItemLog::sole()->total_cost_price)->toBe(1200000.0)
        ->and((float) $this->po->payments()->sole()->amount)->toBe(1200000.0)
        ->and((float) $this->po->fresh()->paid_amount)->toBe(1200000.0);
});

test('correcting older costs preserves newer costs and rejects stale edits', function () {
    Purchasing::create($this->header, [array_replace($this->row, ['unit_cost' => 90000])], 0, null);
    $form = Livewire::test(PurchaseEdit::class, ['purchase' => $this->po]);
    Livewire::test(PurchaseEdit::class, ['purchase' => $this->po])->set($this->key.'.unit_cost', 103000)
        ->call('save')->assertHasNoErrors();
    $form->call('save')->assertHasErrors('purchase');
    expect($this->po->fresh()->balance())->toBe(15000.0)
        ->and((float) $this->item->fresh()->each_price)->toBe(90000.0);
});

test('insufficient stock rolls back the payment and purchase', function () {
    $this->item->update(['left_stock' => 1]);
    Livewire::test(PurchaseEdit::class, ['purchase' => $this->po])->set($this->key.'.quantity', 10)
        ->set('adjustPayment', true)->call('save')->assertHasErrors($this->key.'.quantity');
    expect((float) $this->po->payments()->sole()->amount)->toBe(1530000.0)
        ->and((int) $this->line->fresh()->quantity)->toBe(15);
});
