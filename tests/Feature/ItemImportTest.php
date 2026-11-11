<?php

use App\Livewire\Items;
use App\Models\Category;
use App\Models\Item;
use App\Models\ItemLog;
use App\Models\Owner;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\User;
use App\Support\ItemImport;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;

beforeEach(function () {
    $this->withoutVite();
    Role::firstOrCreate(['name' => 'admin']);
    $this->user = User::factory()->create(['tenant_id' => Tenant::factory()->create()->id]);
    $this->actingAs($this->user);
    $this->piece = Unit::create(['name' => 'ထည်']);
    Owner::create(['name' => 'Shop']);
});

const HEAD = ['Name', 'Size', 'Quantity', 'Sell price', 'Buy price', 'Category', 'Code'];

function importRows(array $rows): ItemImport
{
    $import = new ItemImport(array_merge([HEAD], $rows));
    $import->check();

    return $import;
}

test('the sample file imports: items with sizes and an item without', function () {
    $import = new ItemImport(ItemImport::sample());
    expect($import->check())->toBeTrue();
    $done = $import->save();

    expect($done)->toBe(['created' => 3, 'updated' => 0, 'sizes' => 6, 'quantity' => 30]);

    $jeans = Item::where('name', 'Jeans Slim Fit')->first();
    expect($jeans->has_variants)->toBeTrue()->and($jeans->left_stock)->toBe(10)
        ->and($jeans->category->name)->toBe('Pants');
    $s34 = $jeans->variants()->where('size', '34')->first();
    expect($s34->left_stock)->toBe(2)
        ->and((float) $s34->cost())->toBe(15500.0)
        ->and((float) $s34->priceFor($this->piece->id))->toBe(26000.0);

    $cap = Item::where('name', 'Cap')->first();
    expect($cap->has_variants)->toBeFalse()->and($cap->left_stock)->toBe(10)->and($cap->code)->toBe('CAP-01')
        ->and((float) $cap->each_price)->toBe(2500.0)
        ->and((float) $cap->unitPrices()->first()->price)->toBe(5000.0)
        ->and(ItemLog::where('item_id', $cap->id)->where('type', 'in')->sum('quantity'))->toEqual(10);
});

test('importing again adds stock to the same item and size, and updates prices', function () {
    importRows([['Polo', 'M', 4, 18000, 10000, '', '']])->save();
    $done = importRows([
        ['polo', 'm', 3, 17500, '', '', ''],   // same item and size (any case), keep buy price
        ['Polo', 'L', 2, 18000, 11000, '', ''], // new size
    ])->save();

    $polo = Item::where('name', 'Polo')->first();
    $m = $polo->variants()->where('size', 'M')->first();
    expect($done)->toMatchArray(['created' => 0, 'updated' => 1, 'sizes' => 1, 'quantity' => 5])
        ->and(Item::count())->toBe(1)
        ->and($m->left_stock)->toBe(7)
        ->and((float) $m->cost())->toBe(10000.0)
        ->and((float) $m->priceFor($this->piece->id))->toBe(17500.0)
        ->and($polo->left_stock)->toBe(9)
        ->and($polo->category->name)->toBe('General');
});

test('every row is checked and nothing is saved when one is wrong', function () {
    $import = importRows([
        ['Shirt', 'M', 2, 10000, 5000, '', ''],
        ['Shirt', 'M', 1, 10000, 5000, '', ''],    // row 3: same size twice
        ['', 'L', 1, 1, 1, '', ''],                // row 4: no name
        ['Hat', '', 'abc', 1, 1, '', ''],          // row 5: quantity not a number
        ['Belt', '', 1, '', 1, '', ''],            // row 6: no sell price
        ['Sock', '', 1, 100, '', '', ''],          // row 7: no buy price
        ['Shirt', '', 1, 100, 50, '', ''],         // row 8: sizes and no size mixed
    ]);

    expect($import->errors)->toHaveCount(6);
    foreach ([3, 4, 5, 6, 7, 8] as $row) {
        expect(collect($import->errors)->contains(fn ($e) => str_starts_with($e, "Row $row:")))->toBeTrue();
    }
    expect(Item::count())->toBe(0);
});

test('a code already used by another item is refused', function () {
    importRows([['Cap', '', 1, 100, 50, '', 'C-1']])->save();
    $import = importRows([['Hat', '', 1, 100, 50, '', 'C-1']]);
    expect($import->errors)->toHaveCount(1)->and($import->errors[0])->toContain('C-1');
});

test('an item that has sizes in the shop needs the size in the file', function () {
    importRows([['Polo', 'M', 1, 100, 50, '', '']])->save();
    expect(importRows([['Polo', '', 1, 100, 50, '', '']])->errors)->toHaveCount(1);
});

test('numbers with commas and Myanmar digits are read', function () {
    $import = importRows([['Bag', '', '၁၂', '25,000', '15,000 Ks', '', '']]);
    expect($import->errors)->toBe([]);
    $import->save();
    $bag = Item::first();
    expect($bag->left_stock)->toBe(12)->and((float) $bag->each_price)->toBe(15000.0);
});

test('Myanmar headings work too', function () {
    $import = new ItemImport([['ပစ္စည်းအမည်', 'ဆိုဒ်', 'အရေအတွက်', 'ရောင်းဈေး', 'ဝယ်ဈေး'], ['Bag', 'S', 2, 100, 50]]);
    expect($import->check())->toBeTrue();
});

test('uploading a file on the items page imports it', function () {
    $csv = "Name,Size,Quantity,Sell price,Buy price\nJeans,30,2,25000,15000\nJeans,32,1,25000,15000\n";
    $file = UploadedFile::fake()->createWithContent('items.csv', $csv);

    Livewire::test(Items::class)->call('openImport')->set('importFile', $file)->call('import')
        ->assertHasNoErrors()->assertSet('showImport', false)->assertDispatched('swal:message');

    expect(Item::where('name', 'Jeans')->first()->left_stock)->toBe(3);
});

test('a bad file shows its errors on the page and saves nothing', function () {
    $file = UploadedFile::fake()->createWithContent('items.csv', "Name,Size,Quantity,Sell price,Buy price\nJeans,30,x,25000,15000\n");

    Livewire::test(Items::class)->call('openImport')->set('importFile', $file)->call('import')
        ->assertSet('showImport', true)
        ->assertSee('Row 2');
    expect(Item::count())->toBe(0);
});

test('the sample file downloads as xlsx and csv', function () {
    Livewire::test(Items::class)->call('downloadSample')->assertFileDownloaded('items-import-sample.xlsx');
    Livewire::test(Items::class)->call('downloadSample', 'csv')->assertFileDownloaded('items-import-sample.csv');
});

test('the csv sample, with its BOM, imports as it is', function () {
    ob_start();
    Livewire::test(Items::class)->call('downloadSample', 'csv');
    $out = fopen('php://memory', 'w+');
    fwrite($out, "\xEF\xBB\xBF");
    foreach (ItemImport::sample() as $row) {
        fputcsv($out, $row);
    }
    rewind($out);
    $csv = stream_get_contents($out);
    ob_end_clean();

    $file = UploadedFile::fake()->createWithContent('items.csv', $csv);
    Livewire::test(Items::class)->call('openImport')->set('importFile', $file)->call('import')->assertSet('showImport', false);
    expect(Item::count())->toBe(3);
});

test('retail and wholesale columns: one price column for each unit', function () {
    $this->piece->update(['name' => 'လက်လီ']);
    $wholesale = Unit::create(['name' => 'လက်ကား']);

    $sample = ItemImport::sample();
    expect($sample[0])->toBe(['Name', 'Size', 'Quantity', 'Buy price', 'လက်လီ price', 'လက်ကား price', 'Category', 'Code']);
    $import = new ItemImport($sample);
    expect($import->check())->toBeTrue();
    $import->save();

    $m = Item::where('name', 'Polo Shirt')->first()->variants()->where('size', 'M')->first();
    expect((float) $m->priceFor($this->piece->id))->toBe(18000.0)
        ->and((float) $m->priceFor($wholesale->id))->toBe(15300.0);

    // headings in Myanmar, with ဈေး
    $import = new ItemImport([['အမည်', 'ဆိုဒ်', 'အရေအတွက်', 'ဝယ်ဈေး', 'လက်လီဈေး', 'လက်ကားဈေး'], ['Bag', 'S', 2, 50, 100, 80]]);
    expect($import->check())->toBeTrue();
    $import->save();
    $s = Item::where('name', 'Bag')->first()->variants()->where('size', 'S')->first();
    expect((float) $s->priceFor($wholesale->id))->toBe(80.0);
});

test('a file without any sell price column is refused', function () {
    $import = new ItemImport([['Name', 'Size', 'Quantity', 'Buy price'], ['Bag', '', 1, 1]]);
    expect($import->check())->toBeFalse()->and($import->errors[0])->toContain('Sell price');
});
