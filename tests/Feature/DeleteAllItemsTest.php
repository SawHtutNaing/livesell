<?php

use App\Livewire\Items;
use App\Models\Buyer;
use App\Models\Category;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Item;
use App\Models\ItemLog;
use App\Models\ItemVariant;
use App\Models\ItemVariantPrice;
use App\Models\Purchase;
use App\Models\Role;
use App\Models\Supplier;
use App\Models\Tenant;
use App\Models\User;
use App\Support\DemoShopData;
use App\Support\Permissions;
use App\Support\Tenancy;
use Livewire\Livewire;

afterEach(function () {
    Permissions::flush();
});

beforeEach(function () {
    $this->withoutVite();
    Role::firstOrCreate(['name' => 'admin']);
    $this->user = User::factory()->create(['tenant_id' => Tenant::factory()->create()->id]);
    $this->other = User::factory()->create(['tenant_id' => Tenant::factory()->create()->id]);
    DemoShopData::seed($this->other->tenant, $this->other);
    DemoShopData::seed($this->user->tenant, $this->user);
    $this->actingAs($this->user);
});

test('delete all items removes the items and everything made of them, only in this shop', function () {
    expect(Item::count())->toBe(24)->and(Invoice::count())->toBeGreaterThan(0)->and(Purchase::count())->toBeGreaterThan(0);
    $buyers = Buyer::count();

    Livewire::test(Items::class)->call('deleteAll')->assertDispatched('swal:confirm');
    Livewire::test(Items::class)->call('deleteAllConfirmed')->assertDispatched('swal:message');

    expect(Item::count())->toBe(0)
        ->and(ItemVariant::count())->toBe(0)
        ->and(ItemVariantPrice::count())->toBe(0)
        ->and(ItemLog::count())->toBe(0)
        ->and(Invoice::count())->toBe(0)
        ->and(InvoiceItem::count())->toBe(0)
        ->and(Purchase::count())->toBe(0)
        // kept
        ->and(Buyer::count())->toBe($buyers)
        ->and(Supplier::count())->toBeGreaterThan(0)
        ->and(Category::count())->toBeGreaterThan(0);

    // the other shop is untouched
    Tenancy::runAs($this->other->tenant_id, function () {
        expect(Item::count())->toBe(24)->and(Invoice::count())->toBeGreaterThan(0)->and(Purchase::count())->toBeGreaterThan(0);
    });
});

test('only shop admins can delete all items', function () {
    $staff = User::factory()->create(['tenant_id' => $this->user->tenant_id, 'role_id' => Role::firstOrCreate(['name' => 'staff'])->id]);
    $this->actingAs($staff);

    Livewire::test(Items::class)->assertForbidden();
    $this->actingAs($this->user);
    Permissions::save(['staff' => ['items.list', 'items.delete']]);
    $this->actingAs($staff);

    Livewire::test(Items::class)->call('deleteAll')->assertForbidden();
    Livewire::test(Items::class)->call('deleteAllConfirmed')->assertForbidden();
    expect(Item::count())->toBe(24);
});
