<?php

use App\Livewire\Items;
use App\Models\{Item, Owner, Role, Tenant, User};
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

beforeEach(function () {
    $this->withoutVite();
    Role::firstOrCreate(['name' => 'admin']);
    $this->user = User::factory()->create(['tenant_id' => Tenant::factory()->create()->id]);
    $this->actingAs($this->user);
    $this->owner = Owner::create(['name' => 'Stock owner']);
    for ($n = 1; $n <= 24; $n++) {
        Item::create(['name' => 'Item '.$n, 'code' => 'PAGE-'.$n, 'input_date' => '2026-11-21',
            'quantity' => 1, 'left_stock' => 1, 'each_price' => 0, 'total_cost_price' => 0,
            'owner_id' => $n <= 4 ? $this->owner->id : null, 'low_stock_alert' => $n <= 4 ? 2 : null]);
    }
    DB::table('items')->where('tenant_id', $this->user->tenant_id)->update(['created_at' => '2026-11-21 00:00:00']);
});

test('item pages have stable rows and shared accessible pagination controls', function () {
    $expected = Item::orderByDesc('id')->pluck('id');
    $component = Livewire::test(Items::class)
        ->assertViewHas('items', fn ($rows) => $rows->pluck('id')->all() === $expected->take(10)->all())
        ->assertSee('cc-pagination-current', false)->assertSee('data-items-pagination', false)
        ->assertSee('aria-label="Next page"', false)->assertDontSee('dark:bg-gray-800', false);
    $component->call('nextPage')->assertSet('paginators.page', 2)
        ->assertViewHas('items', fn ($rows) => $rows->pluck('id')->all() === $expected->slice(10, 10)->values()->all());
    $component->call('gotoPage', 3)->assertSet('paginators.page', 3)
        ->assertViewHas('items', fn ($rows) => $rows->count() === 4);
    $component->call('previousPage')->assertSet('paginators.page', 2);
});

test('search and filters start at page one instead of showing an empty later page', function () {
    Livewire::test(Items::class)->call('gotoPage', 3)->set('search', 'PAGE-24')
        ->assertSet('paginators.page', 1)->assertViewHas('items', fn ($rows) => $rows->total() === 1 && $rows->first()->code === 'PAGE-24');
    Livewire::test(Items::class)->call('gotoPage', 3)->set('owner_id', $this->owner->id)
        ->assertSet('paginators.page', 1)->assertViewHas('items', fn ($rows) => $rows->total() === 4);
    Livewire::test(Items::class)->call('gotoPage', 3)->set('lowStockOnly', true)
        ->assertSet('paginators.page', 1)->assertViewHas('items', fn ($rows) => $rows->total() === 4);
    Livewire::test(Items::class)->call('gotoPage', 3)->set('search', 'does-not-exist')
        ->assertSet('paginators.page', 1)->assertViewHas('items', fn ($rows) => $rows->isEmpty());
});

test('an outdated page number is clamped after the item list becomes shorter', function () {
    Livewire::test(Items::class)->call('gotoPage', 25)
        ->assertSet('paginators.page', 3)->assertViewHas('items', fn ($rows) => $rows->currentPage() === 3 && $rows->count() === 4);
});

test('regular Laravel pagination keeps working as links', function () {
    $paginator = new LengthAwarePaginator(range(11, 20), 242, 10, 2, ['path' => '/items']);
    $html = $paginator->links('pagination::tailwind')->toHtml();
    expect($html)->toContain('cc-pagination', 'aria-current="page"', 'href="/items?page=3"')
        ->not->toContain('wire:click', 'dark:bg-gray-800');
});
