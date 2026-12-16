<?php

use App\Livewire\Items;
use App\Models\Item;
use App\Models\ItemLog;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\User;
use App\Support\ItemImport;
use App\Support\Tenancy;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;

beforeEach(function () {
    $this->withoutVite();
    Role::firstOrCreate(['name' => 'admin']);
    $this->user = User::factory()->create(['tenant_id' => Tenant::factory()->create()->id]);
    $this->actingAs($this->user);
});

function importRows(array $rows): ItemImport
{
    $import = new ItemImport([ItemImport::HEADINGS, ...$rows]);
    $import->check();
    return $import;
}

test('the vehicle sample imports plain items without stored selling prices', function () {
    $import = new ItemImport(ItemImport::sample());
    expect(ItemImport::HEADINGS)->toBe(['Name', 'Quantity', 'Buy price', 'Category', 'Code', 'Barcode'])
        ->and($import->check())->toBeTrue();
    expect($import->save())->toBe(['created' => 3, 'updated' => 0, 'sizes' => 0, 'quantity' => 190]);
    $item = Item::where('code', 'MC-001')->firstOrFail();
    expect($item->has_variants)->toBeFalse()
        ->and($item->left_stock)->toBe(100)
        ->and((float) $item->each_price)->toBe(3000.0)
        ->and($item->barcode)->toBe('8850123400012')
        ->and($item->unitPrices()->count())->toBe(0)
        ->and($item->variants()->whereNotNull('size')->count())->toBe(0)
        ->and(Unit::count())->toBe(0)
        ->and(ItemLog::where('item_id', $item->id)->sum('quantity'))->toEqual(100);
});

test('reimporting adds stock and updates buy price while preserving hidden prices and aliases', function () {
    importRows([['Brake Pad', 4, 4500, '', 'BP-01', '001234567890']])->save();
    $item = Item::firstOrFail();
    $item->replaceAliases(['Old alias']);
    $unit = Unit::create(['name' => 'Pcs']);
    $item->units()->attach($unit->id, ['price' => 7500, 'tenant_id' => $this->user->tenant_id]);
    $import = importRows([['brake pad', 3, 5000, '', '', '']]);
    expect($import->errors)->toBe([]);
    $done = $import->save();
    expect($done)->toMatchArray(['created' => 0, 'updated' => 1, 'quantity' => 3])
        ->and(Item::count())->toBe(1)
        ->and($item->fresh()->left_stock)->toBe(7)
        ->and((float) $item->fresh()->each_price)->toBe(5000.0)
        ->and($item->fresh()->code)->toBe('BP-01')
        ->and($item->fresh()->barcode)->toBe('001234567890')
        ->and((float) $item->unitPrices()->value('price'))->toBe(7500.0)
        ->and($item->aliases()->pluck('alias')->all())->toBe(['Old alias']);
});

test('bad rows report their spreadsheet numbers and never partially save', function () {
    $import = importRows([
        ['Brake Pad', 2, 4500, '', '', ''],
        ['Brake Pad', 1, 4500, '', '', ''],
        ['', 1, 100, '', '', ''],
        ['Tyre', 'abc', 28000, '', '', ''],
        ['Oil', 1, -1, '', '', ''],
        ['Spark Plug', 1, '', '', '', ''],
    ]);
    expect($import->errors)->toHaveCount(5);
    foreach ([3, 4, 5, 6, 7] as $row) {
        expect(collect($import->errors)->contains(fn ($error) => str_starts_with($error, "Row $row:")))->toBeTrue();
    }
    $import->save();
    expect(Item::count())->toBe(0)->and(ItemLog::count())->toBe(0);
});

test('duplicate codes and barcodes are refused within the shop and file', function () {
    importRows([['Brake Pad', 1, 4500, '', 'BP-01', '0012345']])->save();
    expect(importRows([['Tyre', 1, 28000, '', 'BP-01', '']])->errors)->toHaveCount(1)
        ->and(importRows([['Oil', 1, 12000, '', '', '0012345']])->errors)->toHaveCount(1)
        ->and(importRows([['A', 1, 10, '', 'X', ''], ['B', 1, 10, '', 'X', '']])->errors)->toHaveCount(1)
        ->and(importRows([['A', 1, 10, '', '', 'NEW'], ['B', 1, 10, '', '', 'NEW']])->errors)->toHaveCount(1);
});

test('import is scoped to the current shop', function () {
    $other = Tenant::factory()->create();
    Tenancy::runAs($other->id, fn () => importRows([['Brake Pad', 10, 50, '', 'BP-01', '0012345']])->save());
    $import = importRows([['Brake Pad', 2, 4500, '', 'BP-01', '0012345']]);
    expect($import->errors)->toBe([]);
    $import->save();
    expect(Item::firstOrFail()->left_stock)->toBe(2)
        ->and(Tenancy::runAs($other->id, fn () => Item::firstOrFail()->left_stock))->toBe(10);
});

test('numbers with commas and Myanmar digits and headings are read', function () {
    $import = new ItemImport([
        ['ပစ္စည်းအမည်', 'အရေအတွက်', 'ဝယ်ဈေး', 'အမျိုးအစား', 'ကုဒ်', 'ဘားကုဒ်'],
        ['Engine Oil', '၁၂', '15,000 Ks', 'Oil', 'OIL-01', '00123'],
    ]);
    expect($import->check())->toBeTrue();
    $import->save();
    $item = Item::firstOrFail();
    expect($item->left_stock)->toBe(12)->and((float) $item->each_price)->toBe(15000.0)
        ->and($item->barcode)->toBe('00123');
});

test('new code and category are generated while blank existing buy prices are preserved', function () {
    importRows([['Tyre', 1, 28000, '', '', '']])->save();
    $item = Item::firstOrFail();
    expect($item->code)->toStartWith('IT-')->and($item->category->name)->toBe('General');
    $import = importRows([['Tyre', 2, '', '', '', '']]);
    expect($import->errors)->toBe([]);
    $import->save();
    expect((float) $item->fresh()->each_price)->toBe(28000.0)
        ->and($item->fresh()->left_stock)->toBe(3);
});

test('removed size and selling price columns are ignored and cannot change hidden prices', function () {
    $import = new ItemImport([
        ['Name', 'Quantity', 'Buy price', 'Size', 'Retail price', 'Medium price', 'Wholesale price'],
        ['Oil', 2, 12000, 'L', 18000, 17000, 16000],
    ]);
    expect($import->check())->toBeTrue();
    $import->save();
    $item = Item::firstOrFail();
    expect($item->has_variants)->toBeFalse()->and($item->unitPrices()->count())->toBe(0)
        ->and($item->variants()->whereNotNull('size')->count())->toBe(0);
});

function xlsxFile(array $rows): UploadedFile
{
    $book = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
    $book->getActiveSheet()->fromArray($rows, null, 'A1', true);
    $book->getActiveSheet()->getStyle('E:F')->getNumberFormat()->setFormatCode('@');
    $path = tempnam(sys_get_temp_dir(), 'vehicle-import');
    try {
        (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($book))->save($path);
        return UploadedFile::fake()->createWithContent('items.xlsx', file_get_contents($path));
    } finally {
        unlink($path);
        $book->disconnectWorksheets();
    }
}

test('uploading the simplified Excel file imports it with leading zero barcodes intact', function () {
    $file = xlsxFile([ItemImport::HEADINGS, ['Brake Pad', 2, 4500, 'Brake Parts', 'BP-01', '001234567890']]);
    Livewire::test(Items::class)->call('openImport')->set('importFile', $file)->call('import')
        ->assertHasNoErrors()->assertSet('showImport', false)->assertDispatched('swal:message');
    $item = Item::firstOrFail();
    expect($item->left_stock)->toBe(2)->and($item->barcode)->toBe('001234567890');
});

test('a bad uploaded file shows errors and saves nothing', function () {
    $file = xlsxFile([ItemImport::HEADINGS, ['Tyre', 'x', 28000, '', '', '']]);
    Livewire::test(Items::class)->call('openImport')->set('importFile', $file)->call('import')
        ->assertSet('showImport', true)->assertSee('Row 2');
    expect(Item::count())->toBe(0);
});

test('only Excel uploads are accepted', function () {
    $file = UploadedFile::fake()->createWithContent('items.csv', "Name,Quantity,Buy price\nTyre,1,28000\n");
    Livewire::test(Items::class)->call('openImport')->set('importFile', $file)->call('import')->assertHasErrors('importFile');
});

test('the vehicle sample downloads and imports without editing it', function () {
    Livewire::test(Items::class)->call('downloadSample')->assertFileDownloaded('vehicle-items-import-sample.xlsx');
    Livewire::test(Items::class)->call('openImport')->set('importFile', xlsxFile(ItemImport::sample()))
        ->call('import')->assertHasNoErrors()->assertSet('showImport', false);
    expect(Item::count())->toBe(3);
});

test('files without the required stock and cost headings are rejected', function () {
    $import = new ItemImport([['Name'], ['Tyre']]);
    expect($import->check())->toBeFalse()->and($import->errors)->toHaveCount(1);
});
