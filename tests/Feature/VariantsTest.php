<?php

use App\Livewire\ItemLogs;
use App\Livewire\ItemVariants;
use App\Models\Item;
use App\Models\ItemLog;
use App\Models\ItemVariant;
use App\Models\Role;
use App\Models\Setting;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\User;
use App\Support\Stock;
use Livewire\Livewire;

beforeEach(function () {
    $this->withoutVite();
    Role::firstOrCreate(['name' => 'admin']);
    $this->user = User::factory()->create(['tenant_id' => Tenant::factory()->create()->id]);
    $this->actingAs($this->user);

    $this->piece = Unit::create(['name' => 'ထည်']);
    $this->item = Item::create([
        'name' => 'Polo Shirt', 'code' => 'PS-1', 'input_date' => now(), 'quantity' => 4,
        'each_price' => 8000, 'total_cost_price' => 32000, 'left_stock' => 4,
    ]);
    $this->item->units()->attach($this->piece->id, ['price' => 15000, 'tenant_id' => $this->user->tenant_id]);
});

function useOptions(bool $size, bool $color): void
{
    Setting::firstOrCreate([])->update(['variant_size' => $size, 'variant_color' => $color]);
}

test('every item has a default variant and items without sizes work as before', function () {
    expect($this->item->variants()->count())->toBe(1)
        ->and($this->item->defaultVariant()->is_default)->toBeTrue();

    Stock::move($this->item->id, null, -1);
    expect($this->item->fresh()->left_stock)->toBe(3);
});

test('sizes only: a shop without colours gets one variant per size', function () {
    useOptions(true, false);

    Livewire::test(ItemVariants::class, ['item' => $this->item])
        ->call('togglePick', 'size', 'M')->call('togglePick', 'size', 'L')
        ->call('togglePick', 'color', 'Red')   // ignored: colours are off for this shop
        ->call('addCombinations')->assertHasNoErrors();

    $labels = $this->item->variants()->where('is_default', false)->get()->pluck('label')->all();
    expect($labels)->toBe(['M', 'L'])
        ->and($this->item->fresh()->has_variants)->toBeTrue()
        ->and($this->item->fresh()->left_stock)->toBe(4); // the 4 from before stay on the default line
});

test('sizes and colours make every pair, never twice', function () {
    useOptions(true, true);

    $page = Livewire::test(ItemVariants::class, ['item' => $this->item])
        ->call('togglePick', 'size', 'M')->call('togglePick', 'size', 'L')
        ->call('togglePick', 'color', 'အပြာ')->call('togglePick', 'color', 'အနီ')
        ->call('addCombinations');
    $page->call('togglePick', 'size', 'm')->call('togglePick', 'color', 'အပြာ')->call('addCombinations');

    expect($this->item->variants()->where('is_default', false)->pluck('option_key')->sort()->values()->all())
        ->toBe(['l|အနီ', 'l|အပြာ', 'm|အနီ', 'm|အပြာ']);
});

test('each variant keeps its own stock, barcode, cost and price; the item shows the total', function () {
    useOptions(true, false);
    $page = Livewire::test(ItemVariants::class, ['item' => $this->item])
        ->call('togglePick', 'size', 'M')->call('togglePick', 'size', 'XL')->call('addCombinations');

    $m = ItemVariant::where('size', 'M')->first();
    $xl = ItemVariant::where('size', 'XL')->first();
    $default = $this->item->defaultVariant();

    $page->set("rows.{$m->id}.stock", 10)
        ->set("rows.{$xl->id}.stock", 3)
        ->set("rows.{$xl->id}.cost_price", 9000)
        ->set("rows.{$xl->id}.prices.{$this->piece->id}", 17000)
        ->set("rows.{$default->id}.stock", 0)
        ->call('generateBarcodes')
        ->call('save')->assertHasNoErrors();

    expect($m->fresh()->left_stock)->toBe(10)
        ->and($xl->fresh()->left_stock)->toBe(3)
        ->and($this->item->fresh()->left_stock)->toBe(13)
        ->and($xl->fresh()->cost())->toBe(9000.0)
        ->and($m->fresh()->cost())->toBe(8000.0)               // the item's cost
        ->and($xl->fresh()->priceFor($this->piece->id))->toBe(17000.0)
        ->and($m->fresh()->priceFor($this->piece->id))->toBe(15000.0)  // the item's price
        ->and($m->fresh()->barcode)->toStartWith('21')
        ->and(Item::findVariantByScan($xl->fresh()->barcode)->id)->toBe($xl->id)
        ->and(ItemLog::where('item_variant_id', $m->id)->value('quantity'))->toBe(10);

    // A stock out from the log page comes off that size only
    Livewire::test(ItemLogs::class, ['item' => $this->item->fresh()])
        ->set('type', 'out')->set('item_variant_id', $xl->id)->set('quantity', 2)->call('save')->assertHasNoErrors();
    expect($xl->fresh()->left_stock)->toBe(1)->and($this->item->fresh()->left_stock)->toBe(11);

    Livewire::test(ItemLogs::class, ['item' => $this->item->fresh()])
        ->set('type', 'out')->set('item_variant_id', $xl->id)->set('quantity', 5)->call('save')->assertHasErrors('quantity');
});

test('a size that was sold is switched off, not deleted; with none left the item is plain again', function () {
    useOptions(true, false);
    Livewire::test(ItemVariants::class, ['item' => $this->item])
        ->call('togglePick', 'size', 'M')->call('addCombinations');
    $m = ItemVariant::where('size', 'M')->first();
    ItemLog::create(['item_id' => $this->item->id, 'item_variant_id' => $m->id, 'type' => 'in', 'quantity' => 1, 'each_price' => 1, 'total_cost_price' => 1]);

    Livewire::test(ItemVariants::class, ['item' => $this->item->fresh()])
        ->set('variantIdToRemove', $m->id)->call('removeConfirmed');

    expect($m->fresh())->not->toBeNull()->and($m->fresh()->active)->toBeFalse()
        ->and($this->item->fresh()->has_variants)->toBeFalse()
        ->and($this->item->fresh()->left_stock)->toBe(4);
});

test('a colour saved earlier still shows after the shop turns colours off', function () {
    useOptions(true, true);
    Livewire::test(ItemVariants::class, ['item' => $this->item])
        ->call('togglePick', 'size', 'M')->call('togglePick', 'color', 'အပြာ')->call('addCombinations');
    useOptions(true, false);

    Livewire::test(ItemVariants::class, ['item' => $this->item->fresh()])->assertSee('အပြာ');
    expect(ItemVariant::where('size', 'M')->first()->label)->toBe('M / အပြာ');
});

test('the settings page saves the options and lists', function () {
    Livewire::test(\App\Livewire\Settings::class)
        ->set('variant_size', true)->set('variant_sizes_text', 'S, M , L,,m, 28')
        ->call('save')->assertHasNoErrors();

    $o = Setting::first()->variantOptions();
    expect($o['size'])->toBeTrue()->and($o['color'])->toBeFalse()->and($o['sizes'])->toBe(['S', 'M', 'L', '28']);
});
