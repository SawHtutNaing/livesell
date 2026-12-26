<?php

use App\Livewire\ItemCreate;
use App\Livewire\Items;
use App\Livewire\RolePermissions;
use App\Models\Category;
use App\Models\Item;
use App\Models\ItemAlias;
use App\Models\Role;
use App\Models\Setting;
use App\Models\Tenant;
use App\Models\User;
use App\Support\ItemCleaner;
use App\Support\Menu;
use App\Support\Permissions;
use App\Support\Telegram\ItemFinder;
use App\Support\Tenancy;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Livewire\Livewire;

afterEach(function () {
    Permissions::flush();
});

beforeEach(function () {
    $this->withoutVite();
    $this->tenant = Tenant::factory()->create();
    $this->user = User::factory()->create(['tenant_id' => $this->tenant->id]);
    $this->actingAs($this->user);
    $this->category = Category::create(['name' => 'Tops']);
    $this->item = Item::create(['name' => 'Polo Shirt', 'code' => 'PO-001', 'input_date' => now(),
        'category_id' => $this->category->id, 'quantity' => 4, 'each_price' => 8000,
        'total_cost_price' => 32000, 'left_stock' => 4]);
});

function smartwearNewItemForm()
{
    return Livewire::test(ItemCreate::class)
        ->set('name', 'Cotton Shirt')->set('code', 'CT-001')
        ->set('category_id', test()->category->id)->set('quantity', 3)
        ->set('each_price', 7000)->set('retail_price', 12000);
}

test('the item list links to a separate create page and has no inline creation form', function () {
    $list = $this->get(route('items'))->assertOk()->assertSee(route('items.create'), false)
        ->assertDontSee('wire:model.live="name"', false);
    $this->get(route('items.create'))->assertOk()->assertSee('wire:model.live="name"', false)
        ->assertSee('wire:model.live="each_price"', false)->assertSee('Supplier (optional)')->assertSee('Back to items')
        ->assertDontSee('Add alias')
        ->assertDontSee('wire:model.live="owner_id_form"', false)->assertDontSee('Search items...');

    $dom = new DOMDocument;
    @$dom->loadHTML('<?xml encoding="UTF-8">'.$list->getContent());
    $headers = [];
    foreach ((new DOMXPath($dom))->query('//thead//th') as $th) {
        $headers[] = trim($th->textContent);
    }
    expect($headers)->toContain('Name', 'Category', 'Left Stock')->not->toContain('Image', 'Owner');
});

test('create item saves its aliases individually without an Owner and returns to the list', function () {
    smartwearNewItemForm()
        ->set('newAlias', 'cotton tee')->call('addAlias')
        ->set('newAlias', 'ကော်တွန်')->call('addAlias')
        ->call('removeAlias', 0)
        ->set('newAlias', 'cotton top')->call('save')->assertHasNoErrors()->assertRedirect(route('items'));
    $item = Item::where('code', 'CT-001')->firstOrFail();
    expect($item->aliases()->orderBy('id')->pluck('alias')->all())->toBe(['ကော်တွန်', 'cotton top'])
        ->and($item->left_stock)->toBe(3)
        ->and((float) $item->each_price)->toBe(7000.0)
        ->and($item->unitPrices()->first()->price)->toEqual(12000)
        ->and(DB::table('owners')->count())->toBe(0);
});

test('aliases are loaded on edit and can be added or removed without changing stock', function () {
    $this->item->replaceAliases(['ပိုလို', 'polo tee']);
    $beforeStock = $this->item->left_stock;
    Livewire::test(Items::class)->call('edit', $this->item->id)
        ->assertSet('aliases', ['ပိုလို', 'polo tee'])
        ->call('removeAlias', 0)->set('newAlias', 'polo top')->call('addAlias')
        ->set('retail_price', 13000)->call('save')->assertHasNoErrors();
    expect($this->item->aliases()->orderBy('id')->pluck('alias')->all())->toBe(['polo tee', 'polo top'])
        ->and($this->item->fresh()->left_stock)->toBe($beforeStock);
});

test('adding a comma string is one alias rather than a comma-separated input format', function () {
    smartwearNewItemForm()->set('newAlias', 'cotton, soft')->call('addAlias')->call('save')->assertHasNoErrors();
    $item = Item::where('code', 'CT-001')->firstOrFail();
    expect($item->aliases()->pluck('alias')->all())->toBe(['cotton, soft']);
});

test('duplicate aliases are rejected after case and whitespace normalization', function () {
    $page = smartwearNewItemForm()->set('newAlias', 'Polo   Tee')->call('addAlias');
    $page->set('newAlias', ' polo tee ')->call('addAlias')->assertHasErrors('newAlias')
        ->assertSet('aliases', ['Polo   Tee']);
    $page->set('newAlias', '')->set('aliases', ['Polo Tee', ' polo  tee '])->call('save')->assertHasErrors('aliases');
    expect(Item::where('code', 'CT-001')->exists())->toBeFalse();
});

test('invalid alias rows prevent the item from being saved', function ($aliases) {
    smartwearNewItemForm()->set('aliases', $aliases)->call('save')->assertHasErrors();
    expect(Item::where('code', 'CT-001')->exists())->toBeFalse();
})->with([
    'blank' => [['']],
    'non-string' => [[['id' => 12]]],
    'too long' => [[str_repeat('a', 121)]],
    'too many' => [array_map(fn ($n) => 'alias '.$n, range(1, 31))],
]);

test('item list searches saved aliases without displaying them on the vehicle shop list', function () {
    $this->item->replaceAliases(['ပိုလို', 'polo tee']);
    Livewire::test(Items::class)->set('search', 'ပိုလို')->set('supplierFilter', 'unknown')
        ->assertSee('Polo Shirt')->assertDontSee('polo tee')
        ->assertViewHas('items', fn ($items) => $items->count() === 1);
});

test('Telegram lookup uses exact partial and misspelled aliases', function () {
    $this->item->replaceAliases(['ပိုလို', 'summer cotton top']);
    expect(ItemFinder::search('ပိုလိုရှိလား')['matches']->pluck('id')->all())->toBe([$this->item->id])
        ->and(ItemFinder::search('summer cotton ရှိလား')['matches']->pluck('id')->all())->toBe([$this->item->id])
        ->and(ItemFinder::search('summer cotton tp')['matches']->pluck('id')->all())->toBe([$this->item->id]);
});

test('aliases are recognized inside longer questions without matching inside unrelated English words', function () {
    $this->item->replaceAliases(['ပိုလို', 'summer cotton top', 'tee']);
    expect(ItemFinder::search('အကို ပိုလိုလေး ပြပေးပါဦး')['matches']->pluck('id')->all())->toBe([$this->item->id])
        ->and(ItemFinder::search('Can I get a summer cotton top today?')['matches']->pluck('id')->all())->toBe([$this->item->id])
        ->and(ItemFinder::search('steel plate')['matches'])->toBeEmpty();
});

test('a failed edit leaves the previous aliases and stock intact', function () {
    $this->item->replaceAliases(['original alias']);
    Livewire::test(Items::class)->call('edit', $this->item->id)->set('aliases', ['new alias'])
        ->set('retail_price', -1)->call('save')->assertHasErrors('retail_price');
    expect($this->item->aliases()->pluck('alias')->all())->toBe(['original alias'])
        ->and($this->item->fresh()->left_stock)->toBe(4);
});

test('a shared alias returns multiple products to choose from', function () {
    $other = Item::create(['name' => 'Linen Shirt', 'code' => 'LN-001', 'input_date' => now(),
        'quantity' => 1, 'each_price' => 1, 'total_cost_price' => 1, 'left_stock' => 1]);
    $this->item->replaceAliases(['summer top']);
    $other->replaceAliases(['summer top']);
    expect(ItemFinder::search('summer top')['matches']->pluck('id')->sort()->values()->all())
        ->toBe(collect([$this->item->id, $other->id])->sort()->values()->all());
});

test('another shop aliases are never visible or editable', function () {
    $shop = Tenant::factory()->create();
    $foreign = Tenancy::runAs($shop->id, function () {
        $item = Item::create(['name' => 'Hidden Coat', 'code' => 'HD-001', 'input_date' => now(),
            'quantity' => 9, 'each_price' => 1, 'total_cost_price' => 9, 'left_stock' => 9]);
        $item->replaceAliases(['SecretOtherShopAlias']);

        return $item;
    });
    expect(ItemAlias::where('alias', 'SecretOtherShopAlias')->exists())->toBeFalse()
        ->and(ItemFinder::search('SecretOtherShopAlias')['matches'])->toBeEmpty();
    expect(fn () => Livewire::test(Items::class)->call('edit', $foreign->id))
        ->toThrow(\Illuminate\Database\Eloquent\ModelNotFoundException::class);
    expect(fn () => ItemAlias::create(['item_id' => $foreign->id, 'alias' => 'intruder']))
        ->toThrow(\Illuminate\Database\Eloquent\ModelNotFoundException::class);
});

test('Owner is removed from routes permissions menu and reports even with saved old menu settings', function () {
    Setting::firstOrCreate([])->update(['sidebar_menu' => [['key' => 'owners.index', 'visible' => true]]]);
    expect(Route::has('owners.index'))->toBeFalse()
        ->and(Permissions::pages())->not->toHaveKey('owners')
        ->and(collect(Menu::visibleItems())->pluck('route')->all())->not->toContain('owners.index');
    $this->get('/owners')->assertNotFound();
    $report = $this->get(route('reports.inventory'))->assertOk();
    expect($report->getContent())->not->toContain('filterOwnerId');
});

test('editing an old item preserves existing records without requiring its legacy owner', function () {
    $id = DB::table('owners')->insertGetId(['name' => 'Legacy Owner', 'tenant_id' => $this->tenant->id]);
    $this->item->forceFill(['owner_id' => $id])->save();
    Livewire::test(Items::class)->call('edit', $this->item->id)->set('retail_price', 13000)
        ->set('newAlias', 'legacy shirt')->call('addAlias')->call('save')->assertHasNoErrors();
    expect($this->item->fresh()->owner_id)->toBe($id)
        ->and($this->item->fresh()->left_stock)->toBe(4)
        ->and(DB::table('owners')->where('id', $id)->exists())->toBeTrue();
});

test('list-only users can browse items but cannot create or edit aliases', function () {
    $staff = User::factory()->create(['tenant_id' => $this->tenant->id,
        'role_id' => Role::firstOrCreate(['name' => 'staff'])->id]);
    Livewire::test(RolePermissions::class)->set('grid.staff.items.list', true)->set('grid.staff.items.create', false)
        ->set('grid.staff.items.edit', false)->call('save');
    $this->actingAs($staff)->get(route('items'))->assertOk()->assertDontSee(route('items.create'), false);
    $this->get(route('items.create'))->assertForbidden();
    Livewire::test(ItemCreate::class)->assertForbidden();
    Livewire::test(Items::class)->set('newAlias', 'forbidden')->call('addAlias')->assertForbidden();
    Livewire::test(Items::class)->call('edit', $this->item->id)->assertForbidden();
});

test('deleting one shops items clears only its aliases', function () {
    $this->item->replaceAliases(['my alias']);
    $shop = Tenant::factory()->create();
    Tenancy::runAs($shop->id, function () {
        $item = Item::create(['name' => 'Other item', 'code' => 'OTH-1', 'input_date' => now(),
            'quantity' => 1, 'each_price' => 1, 'total_cost_price' => 1, 'left_stock' => 1]);
        $item->replaceAliases(['other alias']);
    });
    ItemCleaner::wipeAll();
    expect(ItemAlias::count())->toBe(0)
        ->and(Tenancy::runAs($shop->id, fn () => ItemAlias::pluck('alias')->all()))->toBe(['other alias']);
});
