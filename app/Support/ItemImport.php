<?php
namespace App\Support;

use App\Models\Category;
use App\Models\Item;
use App\Models\ItemLog;
use App\Models\Owner;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;

class ItemImport
{
    public const MAX_ROWS = 2000;
    public const HEADINGS = ['Name', 'Unit', 'Quantity', 'Buy price', 'Retail price', 'Medium price', 'Wholesale price', 'Special price', 'Category', 'Code'];
    public array $errors = [];
    private array $rows = [];
    public function __construct(private array $sheet) {}

    public static function fromFile(string $path): self
    {
        return new self(IOFactory::load($path)->getActiveSheet()->toArray(null, true, false, false));
    }

    public static function sample(): array
    {
        return [self::HEADINGS,
            ['Book', 'Dz', 12, 12000, 18000, 17000, 16000, 15500, 'General', 'BOOK-1'],
            ['Book', 'Pcs', 4, 1000, 1800, 1700, 1600, 1550, 'General', 'BOOK-1']];
    }

    public function check(): bool
    {
        $this->errors = $this->rows = [];
        $head = array_map(fn ($v) => mb_strtolower(trim((string) $v)), $this->sheet[0] ?? []);
        $cols = array_flip($head);
        foreach (['name', 'unit', 'quantity', 'buy price', 'retail price'] as $key) {
            if (! isset($cols[$key])) { $this->errors[] = __('The file must include Name, Unit, Quantity, Buy price and Retail price.'); return false; }
        }
        if (count($this->sheet) > self::MAX_ROWS + 1) { $this->errors[] = __('Too many rows.'); return false; }
        $seen = $codes = $names = [];
        foreach (array_slice($this->sheet, 1) as $index => $cells) {
            if (! array_filter($cells, fn ($c) => trim((string) $c) !== '')) { continue; }
            $get = fn ($name) => trim((string) ($cells[$cols[$name] ?? -1] ?? ''));
            $name = $get('name');
            $unit = match (mb_strtolower($get('unit'))) { 'pcs' => 'Pcs', 'dz', 'dozen' => 'Dz', default => null };
            $row = ['name' => $name, 'unit' => $unit, 'code' => $get('code'), 'category' => $get('category')];
            $error = fn ($msg) => $this->errors[] = __('Row :row', ['row' => $index + 2]) . ' — ' . $msg;
            if ($name === '' || mb_strlen($name) > 255 || ! $unit) { $error(__('Enter an item name and Pcs or Dz.')); continue; }
            $key = mb_strtolower($name) . ':' . $unit;
            if (isset($seen[$key])) { $error(__('The same item and unit appear twice.')); continue; }
            $seen[$key] = true;
            foreach (['quantity', 'buy price', 'retail price', 'medium price', 'wholesale price', 'special price'] as $col) {
                if ($col === 'special price' && ! isset($cols[$col])) { continue; }
                $value = static::number(static::digits($get($col)));
                if ($value === false
                    || ($col === 'special price' && $value > 9999999999.99)
                    || ($value === null && in_array($col, ['quantity', 'buy price', 'retail price']))
                    || ($col === 'quantity' && ($value != floor((float) $value) || $value > 1000000))) {
                    $error(__('Enter valid quantities and prices.')); continue 2;
                }
                $row[$col] = $value;
            }
            $existing = Item::whereRaw('LOWER(name) = ?', [mb_strtolower($name)])->first();
            $code = $row['code'];
            if ($code !== '') {
                if (mb_strlen($code) > 50 || (isset($codes[mb_strtolower($code)]) && $codes[mb_strtolower($code)] !== mb_strtolower($name)) ||
                    (isset($names[mb_strtolower($name)]) && $names[mb_strtolower($name)] !== $code) ||
                    Item::where('code', $code)->when($existing, fn ($q) => $q->whereKeyNot($existing->id))->exists()) {
                    $error(__('This item code is already used or inconsistent.')); continue;
                }
                $codes[mb_strtolower($code)] = mb_strtolower($name);
                $names[mb_strtolower($name)] = $code;
            }
            $this->rows[] = $row;
        }
        if (! $this->rows) { $this->errors[] = __('The file has no items.'); }
        return $this->errors === [];
    }

    public function save(): array
    {
        if ($this->errors || ! $this->rows) { throw new \LogicException('Validate the import before saving.'); }
        return DB::transaction(function () {
            $summary = ['created' => 0, 'updated' => 0, 'quantity' => 0];
            $done = [];
            foreach ($this->rows as $data) {
                $item = Item::where('name', $data['name'])->lockForUpdate()->first();
                $new = ! $item;
                if (! $item) {
                    $owner = Owner::orderBy('id')->first() ?? Owner::create(['name' => __('Shop')]);
                    $category = Category::firstOrCreate(['name' => $data['category'] ?: __('General')]);
                    $item = Item::create(['name' => $data['name'], 'code' => $data['code'] ?: static::newCode(),
                        'category_id' => $category->id, 'owner_id' => $owner->id, 'input_date' => now()->toDateString(),
                        'quantity' => 0, 'left_stock' => 0, 'each_price' => 0, 'total_cost_price' => 0]);
                }
                if (! isset($done[$item->id])) { $summary[$new ? 'created' : 'updated']++; $done[$item->id] = true; }
                $row = $item->unitPrices()->whereHas('unit', fn ($q) => $q->where('name', $data['unit']))->firstOrFail();
                $prices = ['cost_price' => $data['buy price'], 'price' => $data['retail price'],
                    'medium_price' => $data['medium price'], 'wholesale_price' => $data['wholesale price']];
                // Legacy sheets have no Special price column. Keep the stored price in that case.
                if (array_key_exists('special price', $data)) {
                    $prices['special_price'] = $data['special price'];
                }
                $row->update($prices);
                $qty = (int) $data['quantity'];
                if ($qty) {
                    ItemLog::create(['item_id' => $item->id, 'unit_id' => $row->unit_id, 'user_id' => auth()->id(),
                        'type' => 'in', 'quantity' => $qty, 'each_price' => $data['buy price'],
                        'total_cost_price' => $qty * $data['buy price'], 'note' => 'Excel import']);
                    $row->increment('quantity', $qty);
                    Stock::move($item->id, $row->unit_id, $qty);
                }
                Stock::syncItem($item);
                $summary['quantity'] += $qty;
            }
            return $summary;
        });
    }

    /** "25,000" / "၂၅၀၀၀" → 25000; empty → null; anything else that is not a number ≥ 0 → false. */
    private static function number(string $value): float|null|false
    {
        $value = str_replace([',', ' ', 'Ks', 'ks', 'MMK', 'ကျပ်'], '', $value);
        if ($value === '') {
            return null;
        }

        return is_numeric($value) && (float) $value >= 0 ? round((float) $value, 2) : false;
    }

    private static function digits(string $value): string
    {
        return strtr($value, ['၀' => '0', '၁' => '1', '၂' => '2', '၃' => '3', '၄' => '4', '၅' => '5', '၆' => '6', '၇' => '7', '၈' => '8', '၉' => '9']);
    }

    /** A code no other item of the shop has: IT-0001, IT-0002 … */
    private static function newCode(): string
    {
        $n = Item::count() + 1;
        do {
            $code = 'IT-' . str_pad((string) $n++, 4, '0', STR_PAD_LEFT);
        } while (Item::where('code', $code)->exists());

        return $code;
    }
}
