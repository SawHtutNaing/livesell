<?php
use App\Models\{Item, Role, Tenant, User};
use App\Support\ItemImport;
use Livewire\Livewire;

beforeEach(function () {
    $this->withoutVite(); Role::firstOrCreate(['name' => 'admin']);
    $this->actingAs(User::factory()->create(['tenant_id' => Tenant::factory()->create()->id]));
});

test('the sample creates one item with separate Pcs and Dozen records', function () {
    $import = new ItemImport(ItemImport::sample()); expect($import->check())->toBeTrue();
    $done = $import->save(); expect($done['created'])->toBe(1)->and(Item::count())->toBe(1);
    $rows = Item::first()->unitPrices()->with('unit')->get()->keyBy(fn ($r) => $r->unit->name);
    expect($rows['Pcs']->left_stock)->toBe(4)->and($rows['Dozen']->left_stock)->toBe(12)
        ->and((float) $rows['Pcs']->cost_price)->toBe(1000.0)->and((float) $rows['Dozen']->cost_price)->toBe(12000.0);
});

test('reimport adds each unit quantity without creating extra items', function () {
    foreach ([1,2] as $run) { $i = new ItemImport(ItemImport::sample()); expect($i->check())->toBeTrue(); $i->save(); }
    expect(Item::count())->toBe(1)->and(Item::first()->unitPrices()->sum('left_stock'))->toBe(32);
});

test('invalid units, negative and fractional quantities are rejected before saving', function () {
    foreach ([['Box', 1], ['Pcs', -1], ['Dozen', 1.5]] as [$unit, $qty]) {
        $i = new ItemImport([ItemImport::HEADINGS, ['A', $unit, $qty, 100, 200]]);
        expect($i->check())->toBeFalse();
    }
    expect(Item::count())->toBe(0);
});

test('Myanmar digits and commas are accepted for quantities and prices', function () {
    $i = new ItemImport([ItemImport::HEADINGS, ['A', 'Pcs', '၂', '၁,၀၀၀', '၂,၀၀၀']]);
    expect($i->check())->toBeTrue(); $i->save();
    expect(Item::first()->unitPrices()->sum('left_stock'))->toBe(2);
});

test('sample and item exports download from the editor', function () {
    Livewire::test(\App\Livewire\Items::class)->call('downloadSample')->assertFileDownloaded('items-import-sample.xlsx');
    Livewire::test(\App\Livewire\Items::class)->call('export')->assertFileDownloaded('items.xlsx');
});
