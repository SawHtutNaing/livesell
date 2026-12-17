<?php

namespace App\Support;

use App\Models\Category;
use App\Models\Item;
use App\Models\ItemLog;
use App\Models\ItemVariant;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;

class ItemImport
{
    public const MAX_ROWS = 2000;

    public const HEADINGS = ['Name', 'Quantity', 'Buy price', 'Category', 'Code', 'Barcode'];

    private const COLUMNS = [
        'name' => ['name', 'item name', 'item', 'အမည်', 'ပစ္စည်းအမည်', 'ပစ္စည်း အမည်', 'ပစ္စည်း'],
        'quantity' => ['quantity', 'qty', 'stock', 'အရေအတွက်', 'လက်ကျန်'],
        'buy' => ['buy price', 'cost', 'cost price', 'original price', 'ဝယ်ဈေး', 'အရင်း'],
        'category' => ['category', 'အမျိုးအစား'],
        'code' => ['code', 'item code', 'ကုဒ်'],
        'barcode' => ['barcode', 'bar code', 'ဘားကုဒ်'],
    ];

    public array $errors = [];

    private array $items = [];

    public function __construct(private array $sheet)
    {
    }

    public static function fromFile(string $path): self
    {
        return new self(IOFactory::load($path)->getActiveSheet()->toArray(null, true, true, false));
    }

    public static function sample(): array
    {
        return [
            self::HEADINGS,
            ['NGK C7HSA Spark Plug', 100, 3000, 'Electrical Parts', 'MC-001', '8850123400012'],
            ['Honda Wave Front Brake Pads', 40, 4500, 'Brake Parts', 'MC-002', ''],
            ['4T 10W-40 Engine Oil 1L', 50, 12000, 'Engine Oil', 'MC-003', ''],
        ];
    }

    public function check(): bool
    {
        $this->errors = [];
        $this->items = [];
        $rows = array_values($this->sheet);
        $map = $this->headings($rows[0] ?? []);
        if (! isset($map['name'], $map['quantity'], $map['buy'])) {
            $this->errors[] = __('The first row must be the headings: :headings.', ['headings' => implode(', ', self::HEADINGS)]);
            return false;
        }

        $filled = array_filter(array_slice($rows, 1, null, true), fn ($row) => collect($row)->contains(fn ($value) => trim((string) $value) !== ''));
        if (! $filled) {
            $this->errors[] = __('The file has no items.');
            return false;
        }
        if (count($filled) > self::MAX_ROWS) {
            $this->errors[] = __('Too many rows: at most :n at a time.', ['n' => self::MAX_ROWS]);
            return false;
        }

        $names = $codes = $barcodes = [];
        foreach ($filled as $index => $row) {
            $cell = fn (string $key) => isset($map[$key]) ? trim((string) ($row[$map[$key]] ?? '')) : '';
            $error = function (string $message) use ($index): void {
                $this->errors[] = __('Row :row', ['row' => $index + 1]) . ': ' . $message;
            };
            $name = preg_replace('/\s+/u', ' ', $cell('name'));
            $key = mb_strtolower($name);
            if ($name === '' || mb_strlen($name) > 255) {
                $error($name === '' ? __('Name is empty.') : __('Name is too long.'));
                continue;
            }
            if (isset($names[$key])) {
                $error(__(':name is in the file more than once.', ['name' => $name]));
                continue;
            }
            $names[$key] = true;
            $existing = Item::whereRaw('LOWER(name) = ?', [$key])->first();
            if ($existing?->is_service) {
                $error(__('Services do not have stock or purchase costs.'));
                continue;
            }
            if ($existing?->has_variants) {
                $error(__(':name has existing sizes. Import plain items only.', ['name' => $name]));
                continue;
            }
            $qty = self::number($cell('quantity'));
            $buy = self::number($cell('buy'));
            if ($qty === null || $qty === false || floor($qty) !== $qty || $qty > 1000000) {
                $error(__('Quantity must be a whole number between 0 and 1,000,000.'));
                continue;
            }
            if ($buy === false || ($buy === null && ! $existing)) {
                $error(__('Buy price must be a number, 0 or more.'));
                continue;
            }

            $qty = (int) $qty;
            $code = $cell('code');
            $codeKey = mb_strtolower($code);
            if ($code !== '') {
                if (mb_strlen($code) > 50 || isset($codes[$codeKey]) || Item::where('code', $code)->when($existing, fn ($query) => $query->whereKeyNot($existing->id))->exists()) {
                    $error(__('Code :code is too long or is already used by another item.', ['code' => $code]));
                    continue;
                }
                $codes[$codeKey] = true;
            }
            $barcode = $cell('barcode');
            if ($barcode !== '') {
                if (mb_strlen($barcode) > 64 || isset($barcodes[$barcode])
                    || Item::where('barcode', $barcode)->when($existing, fn ($query) => $query->whereKeyNot($existing->id))->exists()
                    || ItemVariant::where('barcode', $barcode)->when($existing, fn ($query) => $query->where('item_id', '!=', $existing->id))->exists()) {
                    $error(__('Barcode :barcode is too long or is already used by another item.', ['barcode' => $barcode]));
                    continue;
                }
                $barcodes[$barcode] = true;
            }
            $category = $cell('category');
            if (mb_strlen($category) > 255) {
                $error(__('Category is too long.'));
                continue;
            }
            $this->items[] = compact('name', 'existing', 'qty', 'buy', 'code', 'barcode', 'category');
        }

        return ! $this->errors;
    }

    public function save(): array
    {
        $summary = ['created' => 0, 'updated' => 0, 'sizes' => 0, 'quantity' => 0];
        if ($this->errors || ! $this->items) {
            return $summary;
        }

        return DB::transaction(function () use ($summary) {
            foreach ($this->items as $row) {
                $item = $row['existing'];
                $changes = [];
                if ($row['category'] !== '' || ! $item) {
                    $category = Category::firstOrCreate(['name' => $row['category'] ?: __('General')]);
                    $changes['category_id'] = $category->id;
                }
                if ($row['code'] !== '' || ! $item) {
                    $changes['code'] = $row['code'] ?: self::newCode();
                }
                if ($row['barcode'] !== '') {
                    $changes['barcode'] = $row['barcode'];
                }
                if ($row['buy'] !== null) {
                    $changes['each_price'] = $row['buy'];
                }
                if ($item) {
                    $item = Item::whereKey($item->id)->lockForUpdate()->firstOrFail();
                    $item->update($changes);
                    $summary['updated']++;
                } else {
                    $item = Item::create($changes + [
                        'name' => $row['name'], 'input_date' => now()->toDateString(),
                        'quantity' => 0, 'left_stock' => 0, 'total_cost_price' => 0,
                    ]);
                    $summary['created']++;
                }
                if ($row['qty'] > 0) {
                    ItemLog::create([
                        'item_id' => $item->id, 'user_id' => auth()->id(), 'type' => 'in',
                        'quantity' => $row['qty'], 'each_price' => $item->each_price,
                        'total_cost_price' => round($row['qty'] * (float) $item->each_price, 2),
                        'note' => __('Excel import'),
                    ]);
                    Stock::move($item->id, null, $row['qty']);
                    $item->increment('quantity', $row['qty']);
                    $summary['quantity'] += $row['qty'];
                }
                $item->refresh()->update(['total_cost_price' => round((float) $item->quantity * (float) $item->each_price, 2)]);
            }
            return $summary;
        });
    }

    private function headings(array $row): array
    {
        $map = [];
        foreach ($row as $index => $heading) {
            $heading = mb_strtolower(trim(preg_replace('/\s+/u', ' ', str_replace("\xEF\xBB\xBF", '', (string) $heading))));
            $heading = trim(preg_replace('/\(.*\)|\*/u', '', $heading));
            foreach (self::COLUMNS as $key => $aliases) {
                if (! isset($map[$key]) && in_array($heading, $aliases, true)) {
                    $map[$key] = $index;
                    break;
                }
            }
        }
        return $map;
    }

    private static function number(string $value): float|null|false
    {
        $value = strtr($value, ['၀' => '0', '၁' => '1', '၂' => '2', '၃' => '3', '၄' => '4', '၅' => '5', '၆' => '6', '၇' => '7', '၈' => '8', '၉' => '9']);
        $value = str_replace([',', ' ', 'Ks', 'ks', 'MMK', 'ကျပ်'], '', $value);
        if ($value === '') {
            return null;
        }
        return is_numeric($value) && (float) $value >= 0 && (float) $value <= 9999999999.99 ? round((float) $value, 2) : false;
    }

    private static function newCode(): string
    {
        $number = Item::count() + 1;
        do {
            $code = 'IT-' . str_pad((string) $number++, 4, '0', STR_PAD_LEFT);
        } while (Item::where('code', $code)->exists());
        return $code;
    }
}
