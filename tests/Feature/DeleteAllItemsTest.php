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
use App\Models\Role;
use App\Models\Tenant;
use App\Models\User;
use App\Support\DemoShopData;
use App\Support\Tenancy;
use Livewire\Livewire;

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
    expect(Item::count())->toBe(24)->and(Invoice::count())->toBeGreaterThan(0);
    $buyers = Buyer::count();

    \App\Support\ItemCleaner::wipeAll();

    expect(Item::count())->toBe(0)
        ->and(ItemVariant::count())->toBe(0)
        ->and(ItemVariantPrice::count())->toBe(0)
        ->and(ItemLog::count())->toBe(0)
        ->and(Invoice::count())->toBe(0)
        ->and(InvoiceItem::count())->toBe(0)
        // kept
        ->and(Buyer::count())->toBe($buyers)
        ->and(Category::count())->toBeGreaterThan(0);

    // the other shop is untouched
    Tenancy::runAs($this->other->tenant_id, function () {
        expect(Item::count())->toBe(24)->and(Invoice::count())->toBeGreaterThan(0);
    });
});

test('bulk reset is absent from the item list', function () {
    $this->get('/items')->assertOk()->assertDontSee('wire:click="deleteAll"', false);
    expect(method_exists(Items::class, 'deleteAll'))->toBeFalse()
        ->and(method_exists(Items::class, 'deleteAllConfirmed'))->toBeFalse()
        ->and(Item::count())->toBe(24);
});
