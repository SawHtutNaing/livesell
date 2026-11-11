<?php

namespace App\Support;

use App\Models\Category;
use App\Models\Item;
use App\Models\ItemLog;
use App\Models\ItemUnit;
use App\Models\ItemVariant;
use App\Models\ItemVariantPrice;
use App\Models\Owner;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;

/**
 * Items from an Excel / CSV file: one row per item, or per size of an item.
 *
 *   Name | Size | Quantity | Buy price | <price for each unit> | Category | Code
 *
 * - The shop's units are its price levels (e.g. လက်လီ / လက်ကား): one sell price column for each,
 *   headed by the unit's name ("လက်လီ", "လက်လီ price", "လက်လီဈေး"). "Sell price" = the first unit.
 * - Rows with the same Name are one item; each row is one of its sizes (Size empty = no sizes).
 * - A new name makes a new item. A name the shop already has: its quantity is ADDED to stock
 *   (logged as stock in), and the prices typed replace the old ones (empty = keep).
 * - Every row is checked first; when any row is wrong nothing is saved.
 */
class ItemImport
{
    public const MAX_ROWS = 2000;

    /** Column => the headings it is recognised by (lower case, English and Myanmar). */
    private const COLUMNS = [
        'name' => ['name', 'item name', 'item', 'အမည်', 'ပစ္စည်းအမည်', 'ပစ္စည်း အမည်', 'ပစ္စည်း'],
        'size' => ['size', 'variant', 'ဆိုဒ်', 'အရွယ်'],
        'quantity' => ['quantity', 'qty', 'stock', 'အရေအတွက်', 'လက်ကျန်'],
        'buy' => ['buy price', 'cost', 'cost price', 'original price', 'ဝယ်ဈေး', 'အရင်း'],
        'category' => ['category', 'အမျိုးအစား'],
        'code' => ['code', 'item code', 'ကုဒ်'],
    ];

    /** @var array<int, string> */
    public array $errors = [];

    /** @var array<string, array{name:string, existing:?Item, code:?string, category:?string, rows:array}> */
    private array $groups = [];

    /** Column index of each price level: unit id => column */
    private array $priceColumns = [];

    /** @var \Illuminate\Support\Collection<int, \App\Models\Unit> */
    private $units;

    /** @param array<int, array<int, mixed>> $sheet rows as read from the file, first row = headings */
    public function __construct(private array $sheet)
    {
    }

    public static function fromFile(string $path): self
    {
        $rows = IOFactory::load($path)->getActiveSheet()->toArray(null, true, false, false);

        return new self($rows);
    }

    /** Heading of a unit's price column in the sample file. */
    public static function priceHeading(\App\Models\Unit $unit, int $unitCount): string
    {
        return $unitCount > 1 ? $unit->name . ' price' : 'Sell price';
    }

    /** The sample file's rows (headings + examples), with a price column for each of the shop's units. */
    public static function sample(): array
    {
        $units = ItemSizes::priceUnits();
        $priceHeads = $units->isEmpty() ? ['Sell price'] : $units->map(fn ($u) => static::priceHeading($u, $units->count()))->all();
        // examples: the first level is the full price, the next ones a little less (e.g. wholesale)
        $prices = fn (int $full) => array_map(fn ($i) => $i === 0 ? $full : ($i === 1 ? (int) round($full * 0.85, -2) : ''), array_keys($priceHeads));

        $examples = [
            ['Jeans Slim Fit', '30', 5, 15000, 25000, 'Pants', ''],
            ['Jeans Slim Fit', '32', 3, 15000, 25000, 'Pants', ''],
            ['Jeans Slim Fit', '34', 2, 15500, 26000, 'Pants', ''],
            ['Polo Shirt', 'M', 4, 10000, 18000, 'Shirts', ''],
            ['Polo Shirt', 'L', 4, 10000, 18000, 'Shirts', ''],
            ['Polo Shirt', 'XL', 2, 10500, 19000, 'Shirts', ''],
            ['Cap', '', 10, 2500, 5000, 'Accessories', 'CAP-01'],
        ];

        $rows = [array_merge(['Name', 'Size', 'Quantity', 'Buy price'], $priceHeads, ['Category', 'Code'])];
        foreach ($examples as [$name, $size, $qty, $buy, $sell, $category, $code]) {
            $rows[] = array_merge([$name, $size, $qty, $buy], $prices($sell), [$category, $code]);
        }

        return $rows;
    }

    /** Read and check every row. True when the file can be saved. */
    public function check(): bool
    {
        $this->errors = [];
        $this->groups = [];

        $rows = array_values($this->sheet);
        $this->units = ItemSizes::priceUnits(true);
        $map = $this->headings($rows[0] ?? []);
        if (! isset($map['name']) || ! $this->priceColumns) {
            $this->errors[] = __('The first row must be the headings: Name, Size, Quantity, Buy price and a sell price column (:units).', [
                'units' => $this->units->map(fn ($u) => static::priceHeading($u, $this->units->count()))->implode(', '),
            ]);
            return false;
        }

        $data = array_slice($rows, 1, null, true);
        $filled = array_filter($data, fn ($row) => collect($row)->contains(fn ($v) => trim((string) $v) !== ''));
        if (! $filled) {
            $this->errors[] = __('The file has no items.');
            return false;
        }
        if (count($filled) > self::MAX_ROWS) {
            $this->errors[] = __('Too many rows: at most :n at a time.', ['n' => self::MAX_ROWS]);
            return false;
        }

        $codesInFile = [];
        foreach ($filled as $index => $row) {
            $line = $index + 1; // Excel row number
            $cell = fn (string $col) => isset($map[$col]) ? trim(static::digits((string) ($row[$map[$col]] ?? ''))) : '';

            $name = preg_replace('/\s+/u', ' ', $cell('name'));
            $size = ItemVariant::clean($cell('size'));
            $err = fn (string $msg) => $this->errors[] = __('Row :row', ['row' => $line]) . ': ' . $msg;

            if ($name === '') {
                $err(__('Name is empty.'));
                continue;
            }
            if (mb_strlen($name) > 255) {
                $err(__('Name is too long.'));
                continue;
            }
            if ($size !== null && mb_strlen($size) > 50) {
                $err(__('Size is too long (at most 50).'));
                continue;
            }

            $qty = static::number($cell('quantity'));
            $buy = static::number($cell('buy'));
            $checks = ['quantity' => [$qty, __('Quantity')], 'buy' => [$buy, __('Buy price')]];
            $prices = [];
            foreach ($this->priceColumns as $unitId => $col) {
                $prices[$unitId] = static::number(trim(static::digits((string) ($row[$col] ?? ''))));
                $checks['price' . $unitId] = [$prices[$unitId], $this->units->firstWhere('id', $unitId)?->name . ' ' . __('Sell price')];
            }
            foreach ($checks as [$value, $label]) {
                if ($value === false) {
                    $err(__(':field must be a number, 0 or more.', ['field' => trim($label)]));
                    continue 2;
                }
            }
            $prices = array_filter($prices, fn ($p) => $p !== null);
            $sell = $prices ? min($prices) : null;
            if ($qty !== null && floor($qty) != $qty) {
                $err(__('Quantity must be a whole number.'));
                continue;
            }

            $key = mb_strtolower($name);
            if (! isset($this->groups[$key])) {
                $existing = Item::whereRaw('LOWER(name) = ?', [$key])->first();
                $this->groups[$key] = ['name' => $existing->name ?? $name, 'existing' => $existing, 'code' => null, 'category' => null, 'first' => $line, 'rows' => []];
            }
            $group = &$this->groups[$key];

            $code = $cell('code');
            if ($code !== '') {
                if (mb_strlen($code) > 50) {
                    $err(__('Code is too long (at most 50).'));
                } elseif ($group['code'] !== null && $group['code'] !== $code) {
                    $err(__('The same item has two different codes.'));
                } elseif (isset($codesInFile[mb_strtolower($code)]) && $codesInFile[mb_strtolower($code)] !== $key) {
                    $err(__('Code :code is used by another item in the file.', ['code' => $code]));
                } elseif (Item::where('code', $code)->when($group['existing'], fn ($q) => $q->whereKeyNot($group['existing']->id))->exists()) {
                    $err(__('Code :code is already used by another item.', ['code' => $code]));
                } else {
                    $group['code'] = $code;
                    $codesInFile[mb_strtolower($code)] = $key;
                }
            }
            if ($cell('category') !== '' && $group['category'] === null) {
                $group['category'] = mb_substr($cell('category'), 0, 255);
            }

            $sizeKey = ItemVariant::key($size, null);
            if (isset($group['rows'][$sizeKey])) {
                $err($size === null
                    ? __(':name is in the file twice without a size.', ['name' => $name])
                    : __(':name, size :size is in the file twice.', ['name' => $name, 'size' => $size]));
                continue;
            }

            // An item either has sizes or not: rows of one item must all have a size, or be one row without
            if ($group['rows'] && (($size === null) !== array_key_exists('', $group['rows']))) {
                $err(__(':name: some rows have a size and some do not. Give every row a size.', ['name' => $name]));
                continue;
            }
            if ($size === null && $group['existing']?->has_variants) {
                $err(__(':name has sizes in the shop. Write the size.', ['name' => $name]));
                continue;
            }

            // A new item, or a new size, needs its sell price; a new item also its buy price
            $existingVariant = $group['existing'] && $size !== null
                ? ItemVariant::where('item_id', $group['existing']->id)->where('option_key', $sizeKey)->first()
                : null;
            $isNewLine = ! $group['existing'] || ($size !== null && ! $existingVariant) || ($size === null && ! $group['existing']->unitPrices()->exists());
            if ($sell === null && $isNewLine) {
                $err(__('Sell price is empty.'));
                continue;
            }
            if ($buy === null && ! $group['existing'] && ! collect($group['rows'])->contains(fn ($r) => $r['buy'] !== null) && $size === null) {
                $err(__('Buy price is empty.'));
                continue;
            }

            $group['rows'][$sizeKey] = ['line' => $line, 'size' => $size, 'qty' => (int) ($qty ?? 0), 'prices' => $prices, 'buy' => $buy];
            unset($group);
        }

        // A new item with sizes needs at least one buy price (the item's own)
        foreach ($this->groups as $group) {
            if (! $group['existing'] && ! collect($group['rows'])->contains(fn ($r) => $r['buy'] !== null) && $group['rows']) {
                $this->errors[] = __('Row :row', ['row' => $group['first']]) . ': ' . __(':name: write the buy price.', ['name' => $group['name']]);
            }
        }

        return ! $this->errors;
    }

    /**
     * Save everything (call check() first).
     *
     * @return array{created:int, updated:int, sizes:int, quantity:int}
     */
    public function save(): array
    {
        $summary = ['created' => 0, 'updated' => 0, 'sizes' => 0, 'quantity' => 0];

        DB::transaction(function () use (&$summary) {
            $ownerId = Owner::orderBy('id')->value('id') ?? Owner::create(['name' => __('Shop')])->id;
            $categories = [];
            $categoryFor = function (?string $name) use (&$categories) {
                $name = $name ?: __('General');
                return $categories[mb_strtolower($name)] ??= (Category::where('name', $name)->value('id') ?? Category::create(['name' => $name])->id);
            };

            foreach ($this->groups as $group) {
                $rows = array_values($group['rows']);
                $withSizes = $rows[0]['size'] !== null;
                $item = $group['existing'];

                if (! $item) {
                    $buy = (float) collect($rows)->first(fn ($r) => $r['buy'] !== null)['buy'];
                    $item = Item::create([
                        'name' => $group['name'],
                        'code' => $group['code'] ?? static::newCode(),
                        'input_date' => now()->toDateString(),
                        'quantity' => 0,
                        'category_id' => $categoryFor($group['category']),
                        'owner_id' => $ownerId,
                        'each_price' => round($buy, 2),
                        'total_cost_price' => 0,
                        'left_stock' => 0,
                    ]);
                    $summary['created']++;
                } else {
                    $changes = array_filter([
                        'code' => $group['code'],
                        'category_id' => $group['category'] ? $categoryFor($group['category']) : null,
                    ]);
                    if (! $withSizes && $rows[0]['buy'] !== null) {
                        $changes['each_price'] = round($rows[0]['buy'], 2);
                    }
                    $changes && $item->update($changes);
                    $summary['updated']++;
                }

                $withSizes ? $this->saveSizes($item, $rows, $summary) : $this->saveSingle($item, $rows[0], $summary);

                $item->refresh();
                $item->update(['total_cost_price' => round((float) $item->quantity * (float) $item->each_price, 2)]);
            }
        });

        return $summary;
    }

    private function saveSingle(Item $item, array $row, array &$summary): void
    {
        foreach ($row['prices'] as $unitId => $price) {
            ItemUnit::updateOrCreate(['item_id' => $item->id, 'unit_id' => $unitId], ['price' => round($price, 2)]);
        }
        if ($row['qty'] > 0) {
            $this->stockIn($item, null, $row['qty'], (float) $item->each_price, null);
            $summary['quantity'] += $row['qty'];
        }
    }

    private function saveSizes(Item $item, array $rows, array &$summary): void
    {
        // First sizes for this item: what it had stays on its own "no size" line
        if (! $item->has_variants) {
            $item->defaultVariant()->update(['left_stock' => (int) $item->left_stock]);
            $item->forceFill(['has_variants' => true])->save();
        }
        // Each price level used: the item gets it too, at its lowest price
        foreach ($this->priceColumns as $unitId => $col) {
            $levelPrices = array_filter(array_map(fn ($r) => $r['prices'][$unitId] ?? null, $rows), fn ($p) => $p !== null);
            if ($levelPrices) {
                ItemSizes::ensureUnitPrice($item, $unitId, (float) min($levelPrices));
            }
        }

        $position = (int) $item->variants()->max('position');
        foreach ($rows as $row) {
            $variant = ItemVariant::where('item_id', $item->id)->where('option_key', ItemVariant::key($row['size'], null))->first();
            if (! $variant) {
                $variant = ItemVariant::create(['item_id' => $item->id, 'size' => $row['size'], 'left_stock' => 0, 'position' => ++$position, 'active' => true]);
                $summary['sizes']++;
            }
            $variant->update(array_filter(['active' => true, 'cost_price' => $row['buy'] !== null ? round($row['buy'], 2) : null], fn ($v) => $v !== null));
            foreach ($row['prices'] as $unitId => $price) {
                ItemVariantPrice::updateOrCreate(['item_variant_id' => $variant->id, 'unit_id' => $unitId], ['price' => round($price, 2)]);
            }
            if ($row['qty'] > 0) {
                $this->stockIn($item, $variant, $row['qty'], (float) $variant->fresh()->cost(), $variant->label);
                $summary['quantity'] += $row['qty'];
            }
        }

        Stock::syncItem($item->fresh());
    }

    private function stockIn(Item $item, ?ItemVariant $variant, int $qty, float $cost, ?string $label): void
    {
        ItemLog::create([
            'item_id' => $item->id,
            'item_variant_id' => $variant?->id,
            'user_id' => auth()->id(),
            'type' => 'in',
            'quantity' => $qty,
            'each_price' => $cost,
            'total_cost_price' => round($qty * $cost, 2),
            'note' => $label ? __('Excel import: :label', ['label' => $label]) : __('Excel import'),
        ]);
        Stock::move($item->id, $variant?->id, $qty);
        $item->increment('quantity', $qty);
    }

    /** Column index of each known heading; price columns go to $priceColumns. */
    private function headings(array $row): array
    {
        $map = [];
        $this->priceColumns = [];
        $unitNames = $this->units->mapWithKeys(fn ($u) => [mb_strtolower(trim($u->name)) => $u->id]);
        $sellColumn = null;
        foreach ($row as $i => $heading) {
            $h = mb_strtolower(trim(preg_replace('/\s+/u', ' ', str_replace("\xEF\xBB\xBF", '', (string) $heading))));
            $h = trim(preg_replace('/\(.*\)|\*/u', '', $h)); // "Buy price (optional)" / "Name *"
            foreach (self::COLUMNS as $col => $names) {
                if (! isset($map[$col]) && in_array($h, $names, true)) {
                    $map[$col] = $i;
                    continue 2;
                }
            }

            // "Sell price" / "ရောင်းဈေး": the first unit's price
            if (in_array($h, ['sell price', 'price', 'selling price', 'sale price', 'ရောင်းဈေး', 'ရောင်းစျေး'], true)) {
                $sellColumn ??= $i;
                continue;
            }

            // A unit's price: "လက်လီ", "လက်လီ price", "လက်လီဈေး", "price လက်လီ"
            $unit = trim(preg_replace('/\b(sell |sale )?price\b|ဈေး|စျေး|:/u', '', $h));
            if ($unit !== '' && isset($unitNames[$unit]) && ! isset($this->priceColumns[$unitNames[$unit]])) {
                $this->priceColumns[$unitNames[$unit]] = $i;
            }
        }

        $first = $this->units->first()?->id;
        if ($sellColumn !== null && $first && ! isset($this->priceColumns[$first])) {
            $this->priceColumns = [$first => $sellColumn] + $this->priceColumns;
        }

        return $map;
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
