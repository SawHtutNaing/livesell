<?php

use App\Livewire\Reports\DeadStockReport;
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
    $this->piece = Unit::firstOrCreate(['name' => 'Pcs']);
});

function stockItem(string $code, int $stock, string $inputDate, float $cost = 1000): Item
{
    return Item::create([
        'name' => "Item $code", 'code' => $code, 'input_date' => $inputDate, 'quantity' => $stock,
        'each_price' => $cost, 'total_cost_price' => $cost * $stock, 'left_stock' => $stock,
    ]);
}

function soldOn(Item $item, string $date): void
{
    $invoice = Invoice::create([
        'invoice_type' => 'sell', 'buyer_name' => 'A', 'buyer_phone' => '09', 'seller_id' => test()->user->id,
        'received_date' => $date, 'total_price' => 1, 'discount' => 0, 'net_total' => 1, 'order_status' => 'completed',
    ]);
    $invoice->items()->create(['item_id' => $item->id, 'unit_id' => test()->piece->id, 'quantity' => 1, 'each_price' => 1]);
}

test('lists items in stock that have not sold for the chosen days', function () {
    $old = stockItem('OLD', 5, now()->subDays(200)->toDateString(), 2000);    // sold 100 days ago
    soldOn($old, now()->subDays(100)->toDateString());
    $fresh = stockItem('FRESH', 5, now()->subDays(200)->toDateString());      // sold last week
    soldOn($fresh, now()->subDays(7)->toDateString());
    stockItem('NEVER', 3, now()->subDays(120)->toDateString(), 5000);          // never sold
    stockItem('NEW', 9, now()->subDays(5)->toDateString());                    // just arrived
    $empty = stockItem('EMPTY', 0, now()->subDays(300)->toDateString());       // nothing left

    Livewire::test(DeadStockReport::class)
        ->assertSee('OLD')->assertSee('NEVER')
        ->assertDontSee('FRESH')->assertDontSee('Item NEW')->assertDontSee('EMPTY')
        ->assertViewHas('totals', fn ($t) => (int) $t->items === 2 && ($t->pieces['Pcs'] ?? 0) === 8
            && (float) $t->value === 25000.0 && (int) $t->never === 1)
        ->set('days', 180)
        ->assertDontSee('OLD')
        ->assertViewHas('totals', fn ($t) => (int) $t->items === 0);
});

test('the report can be opened from its page', function () {
    $this->get(route('reports.dead-stock'))->assertOk()->assertSee('Dead Stock Report');
});
