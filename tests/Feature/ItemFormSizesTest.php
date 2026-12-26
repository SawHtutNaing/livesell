<?php

use App\Livewire\Items;
use App\Models\Item;
use App\Models\ItemLog;
use App\Models\ItemVariant;
use App\Models\ItemVariantPrice;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\User;
use App\Support\Tenancy;
use Livewire\Livewire;

beforeEach(function () {
    $this->withoutVite();
    Role::firstOrCreate(['name' => 'admin']);
    $this->user = User::factory()->create(['tenant_id' => Tenant::factory()->create()->id]);
    $this->actingAs($this->user);
    $this->piece = Unit::create(['name' => 'ထည်']);
    $this->category = \App\Models\Category::create(['name' => 'Pants']);
});

function itemForm(array $fields = [])
{
    $page = Livewire::test(Items::class);
    foreach (array_merge(['category_id' => test()->category->id, 'name' => 'Jeans', 'code' => 'J-1', 'quantity' => 1, 'each_price' => 10000, 'retail_price' => 15000], $fields) as $k => $v) {
        $page->set($k, $v);
    }

    return $page;
}

test('item name must be unique in the shop, on create and on edit', function () {
    itemForm()->call('save')->assertHasNoErrors();
    itemForm(['code' => 'J-2'])->call('save')->assertHasErrors(['name' => 'unique']);

    $other = Item::create(['name' => 'Shirt', 'code' => 'S-1', 'input_date' => now(), 'quantity' => 1, 'each_price' => 1, 'total_cost_price' => 1, 'left_stock' => 1, 'category_id' => $this->category->id]);
    Livewire::test(Items::class)->call('edit', $other->id)->set('name', 'Jeans')->call('save')->assertHasErrors(['name' => 'unique']);
    // keeping its own name is fine
    Livewire::test(Items::class)->call('edit', $other->id)->set('each_price', 2)->set('retail_price', 5)->call('save')->assertHasNoErrors();
});

test('the same item name is fine in another shop', function () {
    itemForm()->call('save')->assertHasNoErrors();

    $otherShop = Tenant::factory()->create();
    Tenancy::runAs($otherShop->id, fn () => Item::create(['name' => 'Polo', 'code' => 'P-9', 'input_date' => now(), 'quantity' => 1, 'each_price' => 1, 'total_cost_price' => 1, 'left_stock' => 1]));

    itemForm(['name' => 'Polo', 'code' => 'P-9'])->call('save')->assertHasNoErrors();
});

test('an item is created with sizes: each with its own buy price, sell price and quantity', function () {
    $page = itemForm()->call('addSize')->call('addSize')
        ->set('sizes.0.size', 'M')->set('sizes.0.cost', '9000')->set('sizes.0.prices.' . $this->piece->id, '15000')->set('sizes.0.stock', '3')
        ->set('sizes.1.size', 'L')->set('sizes.1.cost', '')->set('sizes.1.prices.' . $this->piece->id, '16000')->set('sizes.1.stock', '2');
    expect($page->get('quantity'))->toBe(5);
    $page->call('save')->assertHasNoErrors();

    $item = Item::where('name', 'Jeans')->first();
    expect($item->has_variants)->toBeTrue()->and($item->left_stock)->toBe(5);

    $m = $item->variants()->where('size', 'M')->first();
    $l = $item->variants()->where('size', 'L')->first();
    expect($m->left_stock)->toBe(3)->and((float) $m->cost())->toBe(9000.0)
        ->and((float) $l->cost())->toBe(10000.0)   // empty buy price: the item's own
        ->and((float) $m->priceFor($this->piece->id))->toBe(15000.0)
        ->and((float) $l->priceFor($this->piece->id))->toBe(16000.0)
        ->and($item->defaultVariant()->left_stock)->toBe(0)
        ->and(ItemLog::where('item_id', $item->id)->where('type', 'in')->sum('quantity'))->toEqual(5);
});

test('a size cannot be in the list twice', function () {
    itemForm()->call('addSize')->call('addSize')
        ->set('sizes.0.size', 'M')->set('sizes.0.prices.' . $this->piece->id, '1')
        ->set('sizes.1.size', ' m ')->set('sizes.1.prices.' . $this->piece->id, '1')
        ->call('save')->assertHasErrors(['sizes.1.size']);
    expect(Item::count())->toBe(0);
});

test('editing sizes: prices change, stock changes are logged, sizes are added and removed', function () {
    itemForm()->call('addSize')->call('addSize')
        ->set('sizes.0.size', 'M')->set('sizes.0.prices.' . $this->piece->id, '15000')->set('sizes.0.stock', '3')
        ->set('sizes.1.size', 'L')->set('sizes.1.prices.' . $this->piece->id, '16000')->set('sizes.1.stock', '0')
        ->call('save')->assertHasNoErrors();
    $item = Item::first();

    $page = Livewire::test(Items::class)->call('edit', $item->id);
    expect($page->get('sizes'))->toHaveCount(2)->and($page->get('sizes.0.prices.' . $this->piece->id))->toBe('15000');

    $page->set('sizes.0.prices.' . $this->piece->id, '14000')->set('sizes.0.stock', '1')   // 2 out
        ->call('removeSize', 1)                                          // L had no stock: goes
        ->call('addSize')->set('sizes.1.size', 'XL')->set('sizes.1.prices.' . $this->piece->id, '17000')->set('sizes.1.stock', '4')
        ->call('save')->assertHasNoErrors();

    $item->refresh();
    $m = $item->variants()->where('size', 'M')->first();
    expect($item->left_stock)->toBe(5)
        ->and($m->left_stock)->toBe(1)
        ->and((float) $m->priceFor($this->piece->id))->toBe(14000.0)
        ->and(ItemVariant::where('item_id', $item->id)->where('size', 'L')->exists())->toBeFalse()
        ->and(ItemLog::where('item_variant_id', $m->id)->where('type', 'out')->value('quantity'))->toEqual(2);
});

test('a size that still has stock cannot be removed', function () {
    itemForm()->call('addSize')->set('sizes.0.size', 'M')->set('sizes.0.prices.' . $this->piece->id, '1')->set('sizes.0.stock', '2')->call('save');
    $item = Item::first();

    Livewire::test(Items::class)->call('edit', $item->id)
        ->call('addSize')->set('sizes.1.size', 'L')->set('sizes.1.prices.' . $this->piece->id, '1')
        ->call('removeSize', 0)->call('save')->assertHasErrors(['sizes']);
    expect($item->variants()->where('size', 'M')->value('left_stock'))->toBe(2);
});

test('an item without sizes gets sizes later: its old stock stays on its own line', function () {
    itemForm(['quantity' => 4])->call('save')->assertHasNoErrors();
    $item = Item::first();

    Livewire::test(Items::class)->call('edit', $item->id)
        ->call('addSize')->set('sizes.0.size', 'M')->set('sizes.0.prices.' . $this->piece->id, '1')->set('sizes.0.stock', '2')
        ->call('save')->assertHasNoErrors();

    expect($item->fresh()->left_stock)->toBe(6)
        ->and($item->fresh()->defaultVariant()->left_stock)->toBe(4);
});

test('retail and wholesale: each size has a price for each level, used when selling', function () {
    $wholesale = Unit::create(['name' => 'လက်ကား']);
    $this->piece->update(['name' => 'လက်လီ']);

    $page = itemForm()->call('addSize')
        ->set('sizes.0.size', 'M')->set("sizes.0.prices.{$this->piece->id}", '15000')->set("sizes.0.prices.{$wholesale->id}", '12000')->set('sizes.0.stock', '5')
        ->call('addSize');
    // the new row starts with the prices of the row above
    expect($page->get("sizes.1.prices.{$wholesale->id}"))->toBe('12000');
    $page->set('sizes.1.size', 'L')->set("sizes.1.prices.{$this->piece->id}", '16000')->set("sizes.1.prices.{$wholesale->id}", '')
        ->call('save')->assertHasNoErrors();

    $item = Item::first();
    $m = $item->variants()->where('size', 'M')->first();
    $l = $item->variants()->where('size', 'L')->first();
    expect((float) $m->priceFor($this->piece->id))->toBe(15000.0)
        ->and((float) $m->priceFor($wholesale->id))->toBe(12000.0)
        ->and((float) $l->priceFor($this->piece->id))->toBe(16000.0)
        ->and((float) $l->priceFor($wholesale->id))->toBe(12000.0)   // empty: the item's wholesale price
        ->and($item->unitPrices()->pluck('unit_id')->sort()->values()->all())->toBe([$this->piece->id, $wholesale->id]);

    // the seller sees both levels for size M
    $choices = (new class extends \Livewire\Component {
        use \App\Livewire\Concerns\PicksVariants;
        public array $invoiceItems = [];
        public function choices($item, $variant) { return $this->unitChoices($item, $variant); }
        public function render() { return ''; }
    })->choices($item, $m);
    expect(collect($choices)->pluck('price', 'unit_name')->all())->toBe(['Retail price' => 15000.0, 'Wholesale price' => 12000.0]);

    // editing loads both
    $edit = Livewire::test(Items::class)->call('edit', $item->id);
    expect($edit->get("sizes.0.prices.{$wholesale->id}"))->toBe('12000');
});

test('a size needs at least one sell price', function () {
    itemForm()->call('addSize')->set('sizes.0.size', 'M')->call('save')->assertHasErrors(['sizes.0.prices']);
    expect(Item::count())->toBe(0);
});

test('a future item without sizes can start with no supplier or retail price', function () {
    itemForm(['retail_price' => '', 'quantity' => 0, 'each_price' => ''])->call('save')->assertHasNoErrors();
    $item = Item::sole();
    expect($item->unitPrices()->count())->toBe(0)->and($item->supplier_id)->toBeNull()
        ->and($item->left_stock)->toBe(0)->and($item->logs()->exists())->toBeFalse();
});

test('an item without sizes keeps supplied retail and wholesale prices when selling', function () {
    itemForm(['retail_price' => 15000, 'wholesale_price' => 12000])->call('save')->assertHasNoErrors();
    $item = Item::first();
    $wholesale = Unit::where('name', 'လက်ကား')->first();
    expect($item->unitPrices()->pluck('price', 'unit_id')->map(fn ($p) => (float) $p)->all())
        ->toBe([$this->piece->id => 15000.0, $wholesale->id => 12000.0]);

    // editing loads them; clearing wholesale stops selling it wholesale
    $page = Livewire::test(Items::class)->call('edit', $item->id);
    expect($page->get('retail_price'))->toBe('15000')->and($page->get('wholesale_price'))->toBe('12000');
    $page->set('wholesale_price', '')->call('save')->assertHasNoErrors();
    expect($item->unitPrices()->count())->toBe(1);
});

test('medium price: in the item form, for sizes and when selling, between retail and wholesale', function () {
    itemForm(['retail_price' => 15000, 'medium_price' => 13500, 'wholesale_price' => 12000])->call('save')->assertHasNoErrors();
    $levels = \App\Support\ItemSizes::priceUnits()->pluck('id', 'level');
    $item = Item::first();
    expect((float) $item->unitPrices()->where('unit_id', $levels['medium'])->value('price'))->toBe(13500.0);
    expect(Livewire::test(Items::class)->call('edit', $item->id)->get('medium_price'))->toBe('13500');

    // sizes: three price columns, in order
    $page = itemForm(['name' => 'Polo', 'code' => 'P-1'])->call('addSize');
    expect(array_keys($page->get('sizes.0.prices')))->toBe([$levels['retail'], $levels['medium'], $levels['wholesale']]);
    $page->set('sizes.0.size', 'M')->set("sizes.0.prices.{$levels['retail']}", '18000')->set("sizes.0.prices.{$levels['medium']}", '16500')
        ->set('sizes.0.stock', '3')->call('save')->assertHasNoErrors();
    $polo = Item::where('name', 'Polo')->first();
    $m = $polo->variants()->where('size', 'M')->first();

    $choices = (new class extends \Livewire\Component {
        use \App\Livewire\Concerns\PicksVariants;
        public array $invoiceItems = [];
        public function choices($item, $variant) { return $this->unitChoices($item, $variant); }
        public function render() { return ''; }
    })->choices($polo, $m);
    expect(collect($choices)->pluck('price', 'unit_name')->all())->toBe(['Retail price' => 18000.0, 'Medium price' => 16500.0]);
});
