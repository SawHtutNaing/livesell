<?php

use App\Livewire\InvoiceList;
use App\Livewire\SidebarMenu;
use App\Models\Buyer;
use App\Models\BuyerPointLog;
use App\Models\Invoice;
use App\Models\InvoicePayment;
use App\Models\Item;
use App\Models\Log;
use App\Models\Role;
use App\Models\Setting;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\User;
use App\Support\Menu;
use Livewire\Livewire;

beforeEach(function () {
    $this->withoutVite();
    Role::firstOrCreate(['name' => 'admin']);
    $this->user = User::factory()->create(['tenant_id' => Tenant::factory()->create()->id]);
    $this->actingAs($this->user);
});

test('a shop can reorder and hide its sidebar links', function () {
    $layout = Menu::layout();
    expect($layout[0]['key'])->toBe('dashboard')
        ->and(collect($layout)->firstWhere('key', 'reports.profit-loss')['visible'])->toBeFalse(); // hidden by default

    // Invoices first, Units hidden
    $rows = collect($layout)->map(fn ($r) => $r['key'] === 'units' ? ['key' => 'units', 'visible' => false] : $r);
    $rows = $rows->sortBy(fn ($r) => $r['key'] === 'invoices.list' ? 0 : 1)->values()->all();

    Livewire::test(SidebarMenu::class)->call('save', $rows)->assertRedirect(route('menu.edit'));

    $visible = collect(Menu::visibleItems())->pluck('route');
    expect($visible->first())->toBe('invoices.list')
        ->and($visible)->not->toContain('units')
        ->and($visible)->toContain('items');

    $this->get(route('dashboard'))->assertOk()->assertDontSee('href="' . route('units') . '"', false);

    Livewire::test(SidebarMenu::class)->call('resetToDefault');
    expect(collect(Menu::visibleItems())->pluck('route')->first())->toBe('dashboard');
});

test('unknown or repeated keys from the editor are ignored and new links still appear', function () {
    $clean = Menu::normalize([['key' => 'items', 'visible' => '0'], ['key' => 'nope'], ['key' => 'items', 'visible' => true]]);

    expect($clean[0])->toBe(['key' => 'items', 'visible' => false])
        ->and(count($clean))->toBe(count(Menu::ITEMS));
});

test('menu settings belong to one shop only', function () {
    Setting::firstOrCreate([])->update(['sidebar_menu' => [['key' => 'items', 'visible' => false]]]);

    $other = User::factory()->create(['tenant_id' => Tenant::factory()->create()->id]);
    $this->actingAs($other);
    expect(collect(Menu::visibleItems())->pluck('route'))->toContain('items');
});

test('clean all invoices removes invoices and what belongs to them, and puts stock back', function () {
    $unit = Unit::firstOrCreate(['name' => 'Pcs']);
    $item = Item::create(['name' => 'Tee', 'code' => 'T1', 'input_date' => now(), 'quantity' => 10,
        'each_price' => 1000, 'total_cost_price' => 10000, 'left_stock' => 5]);
    $buyer = Buyer::create(['name' => 'Ma Hla', 'phone' => '0911', 'points' => 0]);

    // A sale of 5 (stock 10 → 5) with a payment and points, and a restocked refund of 2 (→ 7)
    $sale = Invoice::create(['invoice_type' => 'sell', 'buyer_name' => 'Ma Hla', 'buyer_phone' => '0911', 'buyer_id' => $buyer->id,
        'seller_id' => $this->user->id, 'received_date' => now()->toDateString(), 'total_price' => 5000, 'discount' => 0,
        'net_total' => 5000, 'paid_amount' => 2000, 'order_status' => 'completed']);
    $sale->items()->create(['item_id' => $item->id, 'unit_id' => $unit->id, 'quantity' => 5, 'each_price' => 1000]);
    InvoicePayment::create(['invoice_id' => $sale->id, 'buyer_id' => $buyer->id, 'amount' => 2000, 'paid_on' => now()->toDateString()]);
    $refund = Invoice::create(['invoice_type' => 'return', 'original_invoice_id' => $sale->id, 'buyer_name' => 'Ma Hla',
        'seller_id' => $this->user->id, 'received_date' => now()->toDateString(), 'total_price' => 2000, 'discount' => 0,
        'net_total' => 2000, 'order_status' => 'completed', 'restocked' => true]);
    $refund->items()->create(['item_id' => $item->id, 'unit_id' => $unit->id, 'quantity' => 2, 'each_price' => 1000]);
    $item->unitPrices()->where('unit_id', $unit->id)->update(['left_stock' => 7]);
    \App\Support\Stock::syncItem($item);

    BuyerPointLog::create(['buyer_id' => $buyer->id, 'invoice_id' => $sale->id, 'type' => 'earn', 'change' => 5, 'balance_after' => 5]);
    BuyerPointLog::create(['buyer_id' => $buyer->id, 'type' => 'adjust', 'change' => 10, 'balance_after' => 15, 'note' => 'Gift']);
    $buyer->update(['points' => 15]);

    Livewire::test(InvoiceList::class)->call('cleanAll')->assertDispatched('swal:confirm');
    Livewire::test(InvoiceList::class)->call('cleanAllConfirmed')->assertDispatched('swal:message');

    expect(Invoice::count())->toBe(0)
        ->and(\App\Models\InvoiceItem::count())->toBe(0)
        ->and(InvoicePayment::count())->toBe(0)
        ->and(Log::where('loggable_type', Invoice::class)->count())->toBe(0)
        ->and($item->fresh()->left_stock)->toBe(10)          // 7 + 5 sold − 2 refunded
        ->and($buyer->fresh()->points)->toBe(10)             // the manual gift stays
        ->and(BuyerPointLog::count())->toBe(1)
        ->and(Item::count())->toBe(1)->and(Buyer::count())->toBe(1);
});

test('clean all invoices is for shop admins only and leaves other shops alone', function () {
    $otherTenant = Tenant::factory()->create();
    \App\Support\Tenancy::runAs($otherTenant->id, fn () => Invoice::create(['invoice_type' => 'sell', 'buyer_name' => 'X',
        'seller_id' => $this->user->id, 'received_date' => now()->toDateString(), 'total_price' => 1, 'discount' => 0,
        'net_total' => 1, 'order_status' => 'completed']));

    Livewire::test(InvoiceList::class)->call('cleanAllConfirmed');
    expect(\App\Support\Tenancy::runAs($otherTenant->id, fn () => Invoice::count()))->toBe(1);

    $staff = User::factory()->create(['tenant_id' => $this->user->tenant_id, 'role_id' => Role::firstOrCreate(['name' => 'staff'])->id]);
    $this->actingAs($staff);
    Livewire::test(InvoiceList::class)->call('cleanAll')->assertForbidden();
});
