<?php
use App\Models\{Item, Role, Tenant, User};
use App\Support\ItemImport;
use Livewire\Livewire;

beforeEach(function () {
    $this->withoutVite(); Role::firstOrCreate(['name' => 'admin']);
    $this->actingAs(User::factory()->create(['tenant_id' => Tenant::factory()->create()->id]));
});

test('the sample creates one item with separate Pcs and Dz records', function () {
    $import = new ItemImport(ItemImport::sample()); expect($import->check())->toBeTrue();
    $done = $import->save(); expect($done['created'])->toBe(1)->and(Item::count())->toBe(1);
    $rows = Item::first()->unitPrices()->with('unit')->get()->keyBy(fn ($r) => $r->unit->name);
    expect($rows['Pcs']->left_stock)->toBe(4)->and($rows['Dz']->left_stock)->toBe(12)
        ->and((float) $rows['Pcs']->cost_price)->toBe(1000.0)->and((float) $rows['Dz']->cost_price)->toBe(12000.0);
});

test('reimport adds each unit quantity without creating extra items', function () {
    foreach ([1,2] as $run) { $i = new ItemImport(ItemImport::sample()); expect($i->check())->toBeTrue(); $i->save(); }
    expect(Item::count())->toBe(1)->and(Item::first()->unitPrices()->sum('left_stock'))->toBe(32);
});

test('invalid units, negative and fractional quantities are rejected before saving', function () {
    foreach ([['Box', 1], ['Pcs', -1], ['Dz', 1.5]] as [$unit, $qty]) {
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

test('the fourth price exports by unit and older sheets preserve it', function () {
    $import = new ItemImport(ItemImport::sample());
    expect($import->check())->toBeTrue();
    $import->save();

    $legacy = new ItemImport([['Name', 'Unit', 'Quantity', 'Buy price', 'Retail price', 'Medium price', 'Wholesale price', 'Category', 'Code'],
        ['Book', 'Pcs', 1, 1000, 1800, 1700, 1600, 'General', 'BOOK-1']]);
    expect($legacy->check())->toBeTrue();
    $legacy->save();
    foreach ([new \App\Exports\ItemsExport('', null, null), new \App\Exports\InventoryReportExport()] as $export) {
        $rows = $export->collection()->map(fn ($row) => array_combine($export->headings(), $row))->keyBy('Unit');
        expect((float) $rows['Pcs']['Special price'])->toBe(1550.0)
            ->and((float) $rows['Dz']['Special price'])->toBe(15500.0)
            ->and((float) $rows['Pcs']['Wholesale price'])->toBe(1600.0);
    }
});

test('invalid special prices reject the import and Myanmar prices are accepted', function () {
    $headings = ['Name', 'Unit', 'Quantity', 'Buy price', 'Retail price', 'Special price'];
    foreach ([-1, 'abc', '10000000000'] as $invalid) {
        $import = new ItemImport([$headings, ['Pen', 'Pcs', 2, 100, 200, $invalid]]);
        expect($import->check())->toBeFalse();
    }
    $import = new ItemImport([$headings, ['Pen', 'Pcs', 2, 100, 200, '၁၅၀']]);
    expect($import->check())->toBeTrue();
    $import->save();
    expect((float) Item::first()->unitPrices()->max('special_price'))->toBe(150.0);
});
