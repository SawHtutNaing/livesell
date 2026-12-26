<?php

use App\Livewire\ItemCreate;
use App\Livewire\Items;
use App\Livewire\InvoiceCreate;
use App\Livewire\InvoiceEdit;
use App\Livewire\InvoiceList;
use App\Livewire\Settings;
use App\Models\Category;
use App\Models\Invoice;
use App\Models\Item;
use App\Models\Role;
use App\Models\Setting;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\User;
use App\Support\ItemSizes;
use Livewire\Livewire;

beforeEach(function () {
    $this->withoutVite();
    Role::firstOrCreate(['name' => 'admin']);
    $this->user = User::factory()->create(['tenant_id' => Tenant::factory()->create()->id]);
    $this->actingAs($this->user);
    $this->category = Category::create(['name' => 'Brake Parts']);
});

function vehicleItemForm()
{
    return Livewire::test(ItemCreate::class)->set('name', 'Brake Pad')->set('code', 'BP-01')
        ->set('category_id', test()->category->id)->set('quantity', 5)->set('each_price', 4500);
}

test('items save without sizes aliases images or selling prices', function () {
    vehicleItemForm()->call('save')->assertHasNoErrors()->assertRedirect(route('items'));
    $item = Item::firstOrFail();
    expect($item->left_stock)->toBe(5)->and((float) $item->each_price)->toBe(4500.0)
        ->and($item->has_variants)->toBeFalse()->and($item->image)->toBeNull()
        ->and($item->aliases()->count())->toBe(0)->and($item->unitPrices()->count())->toBe(0)
        ->and($item->variants()->whereNotNull('size')->count())->toBe(0);
});

test('manually priced sales work for an item without any saved selling price', function () {
    vehicleItemForm()->call('save')->assertHasNoErrors();
    $item = Item::firstOrFail();
    Livewire::test(InvoiceCreate::class)->set('walk_in', true)->call('selectItem', 0, $item->id)
        ->assertSet('invoiceItems.0.price', '')
        ->set('invoiceItems.0.price', 6250)->set('invoiceItems.0.quantity', 2)
        ->assertSet('net_total', 12500.0)->assertSet('paid_now', 12500.0)
        ->set('invoiceItems.0.total', 1)
        ->call('save')->assertHasNoErrors();
    $sale = Invoice::firstOrFail();
    expect((float) $sale->net_total)->toBe(12500.0)
        ->and((float) $sale->items()->first()->each_price)->toBe(6250.0)
        ->and((float) $sale->paid_amount)->toBe(12500.0)
        ->and($item->fresh()->left_stock)->toBe(3)
        ->and($item->unitPrices()->count())->toBe(0);

    Livewire::test(InvoiceEdit::class, ['invoice' => $sale])
        ->set('invoiceItems.0.price', 6500)->call('save')->assertHasNoErrors();
    expect((float) $sale->fresh()->net_total)->toBe(13000.0)
        ->and((float) $sale->payments()->sum('amount'))->toBe(13000.0);
});

test('new and copied sales use AUM while existing DD numbers stay unchanged', function () {
    vehicleItemForm()->call('save')->assertHasNoErrors();
    Livewire::test(InvoiceCreate::class)->set('walk_in', true)->call('selectItem', 0, Item::sole()->id)
        ->set('invoiceItems.0.price', 6250)->call('save')->assertHasNoErrors();
    $sale = Invoice::sole();
    expect($sale->invoice_number)->toBe(sprintf('AUM%06d', $sale->id));

    $sale->update(['invoice_number' => 'DD000835']);
    Livewire::test(InvoiceList::class)->call('copyInvoice', $sale->id)->assertHasNoErrors();
    $copy = Invoice::whereKeyNot($sale->id)->sole();
    expect($copy->invoice_number)->toBe(sprintf('AUM%06d', $copy->id))
        ->and($sale->fresh()->invoice_number)->toBe('DD000835');
});

test('retail price prefills a sale and manual changes remain authoritative', function () {
    vehicleItemForm()->set('retail_price', 51000)->set('wholesale_price', 45000)->call('save')->assertHasNoErrors();
    $item = Item::firstOrFail();
    Livewire::test(InvoiceCreate::class)->set('walk_in', true)
        ->set('invoiceItems.0.quantity', 2)->call('selectItem', 0, $item->id)
        ->assertSet('invoiceItems.0.price', 51000.0)->assertSet('net_total', 102000.0)
        ->set('invoiceItems.0.price', 49500)->set('invoiceItems.0.quantity', 3)
        ->assertSet('net_total', 148500.0)->call('save')->assertHasNoErrors();
    $sale = Invoice::firstOrFail();
    expect((float) $sale->items()->first()->each_price)->toBe(49500.0);

    $retailUnit = ItemSizes::priceUnits()->firstWhere('level', 'retail');
    ItemSizes::setUnitPrice($item, $retailUnit->id, 52000);
    Livewire::test(InvoiceEdit::class, ['invoice' => $sale])
        ->assertSet('invoiceItems.0.price', 49500.0)
        ->set('invoiceItems.0.quantity', 2)->assertSet('net_total', 99000.0)
        ->call('addItem')->call('selectItem', 1, $item->id)
        ->assertSet('invoiceItems.1.price', 52000.0)
        ->set('invoiceItems.1.price', 50000)->call('save')->assertHasNoErrors();
    expect((float) $sale->fresh()->net_total)->toBe(149000.0);
});

test('selecting another item clears the previous price when retail is absent', function () {
    vehicleItemForm()->set('retail_price', 51000)->call('save')->assertHasNoErrors();
    $retailItem = Item::firstOrFail();
    $withoutPrice = Item::create(['name' => 'Oil', 'code' => 'OIL', 'input_date' => now(),
        'quantity' => 5, 'left_stock' => 5, 'each_price' => 1000, 'total_cost_price' => 5000]);
    Livewire::test(InvoiceCreate::class)->call('selectItem', 0, $retailItem->id)
        ->assertSet('invoiceItems.0.price', 51000.0)->set('invoiceItems.0.price', 49000)
        ->call('selectItem', 0, $withoutPrice->id)
        ->assertSet('invoiceItems.0.price', '')->assertSet('net_total', 0.0);
});

test('a zero retail price stays editable without falling back to wholesale', function () {
    vehicleItemForm()->set('retail_price', 0)->set('wholesale_price', 45000)->call('save')->assertHasNoErrors();
    Livewire::test(InvoiceCreate::class)->call('selectItem', 0, Item::firstOrFail()->id)
        ->assertSet('invoiceItems.0.price', 0.0)->set('invoiceItems.0.price', 1000)
        ->assertSet('net_total', 1000.0);
});

test('buy price labels are used on item screens and exports', function () {
    vehicleItemForm()->call('save')->assertHasNoErrors();
    Livewire::test(ItemCreate::class)->assertSee('Buy Price')->assertDontSee('Original Price');
    Livewire::test(Items::class)->call('edit', Item::firstOrFail()->id)
        ->assertSee('Buy Price')->assertDontSee('Original Price');
    foreach ([new \App\Exports\ItemsExport('', null, null), new \App\Exports\InventoryReportExport(null, null, null, '')] as $export) {
        expect($export->headings())->toContain('Buy Price')->not->toContain('Original Price');
    }
});

test('manual price is required and rejects negative amounts', function () {
    vehicleItemForm()->call('save');
    $item = Item::firstOrFail();
    $page = Livewire::test(InvoiceCreate::class)->call('selectItem', 0, $item->id)
        ->call('save')->assertHasErrors('invoiceItems.0.price');
    $page->set('invoiceItems.0.price', -100)->call('save')->assertHasErrors('invoiceItems.0.price');
    expect(Invoice::count())->toBe(0)->and($item->fresh()->left_stock)->toBe(5);
});

test('editing basic item information preserves old hidden fields', function () {
    vehicleItemForm()->call('save');
    $item = Item::firstOrFail();
    $item->update(['image' => 'items/old-image.png']);
    $item->replaceAliases(['SavedAlias']);
    $unit = Unit::create(['name' => 'Pcs']);
    $item->units()->attach($unit->id, ['price' => 7000, 'tenant_id' => $this->user->tenant_id]);
    Livewire::test(Items::class)->call('edit', $item->id)->set('name', 'Front Brake Pad')
        ->call('save')->assertHasNoErrors();
    expect($item->fresh()->name)->toBe('Front Brake Pad')
        ->and($item->fresh()->image)->toBe('items/old-image.png')
        ->and($item->aliases()->pluck('alias')->all())->toBe(['SavedAlias'])
        ->and((float) $item->unitPrices()->where('unit_id', $unit->id)->value('price'))->toBe(7000.0);
});

test('item pages omit aliases medium price sizes and image controls', function () {
    vehicleItemForm()->call('save');
    $item = Item::firstOrFail();
    $item->replaceAliases(['SavedAlias']);
    $item->update(['image' => 'items/old-image.png']);
    foreach ([Livewire::test(ItemCreate::class), Livewire::test(Items::class)->call('edit', $item->id)] as $page) {
        foreach (['Medium price', 'Item Image', 'Item aliases', 'Each size has its own buy price'] as $label) {
            $page->assertDontSee($label);
        }
        $page->assertDontSee('wire:model="image"', false)->assertDontSee('wire:model="newAlias"', false);
    }
    Livewire::test(Items::class)->assertDontSee('SavedAlias')->assertDontSee('old-image.png');
});

test('settings hide unused feature panels and default options remain empty', function () {
    $page = Livewire::test(Settings::class);
    $page->assertDontSee('Enable loyalty points')->assertDontSee('Loyalty points')
        ->assertDontSee('Sizes and colours')->assertDontSee('wire:model.live="variant_size"', false);
    $setting = Setting::firstOrFail();
    expect($setting->loyalty_points_enabled)->toBeFalse()
        ->and($setting->variant_size)->toBeFalse()->and($setting->variant_color)->toBeFalse()
        ->and($setting->variant_sizes)->toBeNull()->and($setting->variant_colors)->toBeNull();
});
