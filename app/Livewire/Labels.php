<?php

namespace App\Livewire;

use App\Models\Item;
use App\Models\Purchase;
use App\Models\Setting;
use App\Support\Barcodes;
use App\Support\Permissions;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Barcode stickers: pick items (or a whole purchase), how many of each, and print them on
 * a thermal label printer (40×30 / 50×30 mm) or an A4 sticker sheet (24 / 40 per page).
 * Printing happens in a separate frame, so the receipt / invoice printing is not touched.
 */
#[Layout('layouts.app')]
class Labels extends Component
{
    /** @var array<int, array{item_id:int, name:string, code:string, barcode:?string, price:?float, qty:int}> */
    public array $lines = [];

    public string $search = '';
    public array $results = [];
    public string $scanCode = '';

    // Sticker settings (saved for the shop)
    public string $format = 'thermal_40x30';
    public array $fields = [];
    public float $offset_top = 0;
    public float $offset_left = 0;
    public int $skip = 0; // A4: stickers already used on the first sheet

    public function mount(): void
    {
        Permissions::authorize('labels.list');

        $settings = Setting::firstOrCreate([])->labelSettings();
        $this->format = $settings['format'];
        $this->fields = $settings['fields'];
        $this->offset_top = $settings['offset_top'];
        $this->offset_left = $settings['offset_left'];

        // From a purchase: one sticker per piece bought
        if ($purchaseId = (int) request()->query('purchase')) {
            $purchase = Purchase::with('items')->find($purchaseId);
            foreach ($purchase?->items ?? [] as $line) {
                $this->addItem($line->item_id, (int) $line->quantity, $line->item_variant_id);
            }
        }

        // From the Items page: ?items=3 or ?items=3,5,8
        foreach (array_filter(array_map('intval', explode(',', (string) request()->query('items')))) as $itemId) {
            $this->addItem($itemId, 1);
        }
    }

    // ------------------------------------------------------------ lines

    public function addItem(int $itemId, int $qty = 1, ?int $variantId = null): void
    {
        $item = Item::with('unitPrices.unit')->find($itemId);
        if (! $item) {
            return;
        }

        // Items with sizes / colours: a sticker line per size (all of them, unless one was given)
        if ($item->has_variants) {
            $variants = $item->variants()
                ->when($variantId, fn ($q) => $q->whereKey($variantId), fn ($q) => $q->where('is_default', false)->where('active', true))
                ->get();
            foreach ($variants as $variant) {
                $this->addLine($item, $variant, $qty);
            }
            return;
        }

        $this->addLine($item, null, $qty);
    }

    private function addLine(Item $item, ?\App\Models\ItemVariant $variant, int $qty): void
    {
        foreach ($this->lines as $i => $line) {
            if ($line['item_id'] === $item->id && (int) ($line['item_variant_id'] ?? 0) === (int) $variant?->id) {
                $this->lines[$i]['qty'] = min(1000, $line['qty'] + max(1, $qty));
                return;
            }
        }

        // Price of one piece: the cheapest unit's price (the size's own price if it has one)
        $unit = $item->unitPrices->sortBy(fn ($p) => [(float) $p->price, $p->id])->first();
        $price = $unit ? ($variant ? $variant->priceFor($unit->unit_id) : (float) $unit->price) : null;

        $this->lines[] = [
            'item_id' => $item->id,
            'item_variant_id' => $variant?->id,
            'name' => $item->name,
            'variant' => $variant?->label ?? '',
            'code' => (string) $item->code,
            'barcode' => ($variant ? $variant->barcode : $item->barcode) ?: null,
            'price' => $price !== null ? (float) $price : null,
            'qty' => min(1000, max(1, $qty)),
        ];
    }

    public function updatedSearch(): void
    {
        $term = trim($this->search);
        $this->results = mb_strlen($term) < 2 ? [] : Item::query()
            ->where(fn ($q) => $q->where('name', 'like', "%{$term}%")
                ->orWhere('code', 'like', "%{$term}%")
                ->orWhere('barcode', $term))
            ->orderBy('name')->limit(8)
            ->get(['id', 'name', 'code', 'barcode', 'left_stock'])
            ->map(fn ($i) => ['id' => $i->id, 'name' => $i->name, 'code' => $i->code, 'barcode' => $i->barcode, 'stock' => $i->left_stock])
            ->all();
    }

    public function pick(int $itemId): void
    {
        $this->addItem($itemId);
        $this->search = '';
        $this->results = [];
    }

    public function scan(): void
    {
        $code = trim($this->scanCode);
        $this->scanCode = '';
        $this->resetErrorBag('scanCode');
        if ($code === '') {
            return;
        }

        $scanned = Item::findVariantByScan($code);
        if (! $scanned?->item) {
            $this->addError('scanCode', __('No item with barcode or code ":code".', ['code' => $code]));
            return;
        }
        $this->addItem($scanned->item->id, 1, $scanned->is_default ? null : $scanned->id);
        $this->dispatch('scanned');
    }

    /** One sticker per piece in stock, for every line. */
    public function qtyFromStock(): void
    {
        foreach ($this->lines as $i => $line) {
            $stock = \App\Support\Stock::available((int) $line['item_id'], $line['item_variant_id'] ?? null);
            $this->lines[$i]['qty'] = min(1000, max(1, $stock));
        }
    }

    public function updatedLines($value, $key): void
    {
        [$index, $field] = array_pad(explode('.', $key), 2, null);
        if (! isset($this->lines[$index])) {
            return;
        }
        if ($field === 'qty') {
            $this->lines[$index]['qty'] = min(1000, max(0, (int) $value));
        }
        if ($field === 'price') {
            $this->lines[$index]['price'] = $value === '' || $value === null ? null : max(0, round((float) $value, 2));
        }
    }

    public function removeLine(int $index): void
    {
        unset($this->lines[$index]);
        $this->lines = array_values($this->lines);
    }

    public function clear(): void
    {
        $this->lines = [];
    }

    /** Make in-store barcodes for the items on the list that have none. */
    public function generateMissing(): void
    {
        Permissions::authorize('items.edit');
        foreach ($this->lines as $i => $line) {
            if ($line['barcode']) {
                continue;
            }
            $item = Item::find($line['item_id']);
            if ($line['item_variant_id'] ?? null) {
                $variant = \App\Models\ItemVariant::where('item_id', $item?->id)->find($line['item_variant_id']);
                if ($variant && ! $variant->barcode) {
                    $variant->update(['barcode' => Barcodes::generate($item, $variant)]);
                }
                $this->lines[$i]['barcode'] = $variant?->barcode;
                continue;
            }
            if ($item && ! $item->barcode) {
                $item->update(['barcode' => Barcodes::generate($item)]);
            }
            $this->lines[$i]['barcode'] = $item?->barcode;
        }
        $this->dispatch('swal:message', ['icon' => 'success', 'title' => __('Barcodes made.')]);
    }

    // ------------------------------------------------------------ settings

    public function updated($name): void
    {
        if (in_array(explode('.', $name)[0], ['format', 'fields', 'offset_top', 'offset_left'], true)) {
            $this->saveSettings();
        }
    }

    private function saveSettings(): void
    {
        if (! array_key_exists($this->format, Setting::LABEL_FORMATS)) {
            $this->format = 'thermal_40x30';
        }
        $this->offset_top = max(-10, min(10, round((float) $this->offset_top, 1)));
        $this->offset_left = max(-10, min(10, round((float) $this->offset_left, 1)));

        $fields = [];
        foreach (Setting::LABEL_FIELDS as $key => $_) {
            $fields[$key] = (bool) ($this->fields[$key] ?? false);
        }
        $this->fields = $fields;

        Setting::firstOrCreate([])->update(['label_settings' => [
            'format' => $this->format,
            'fields' => $fields,
            'offset_top' => $this->offset_top,
            'offset_left' => $this->offset_left,
        ]]);
    }

    /**
     * What the browser needs to draw the stickers.
     */
    public function sheet(): array
    {
        $settings = Setting::firstOrCreate([]);
        [$label, $w, $h, $cols, $rows] = Setting::LABEL_FORMATS[$this->format] ?? Setting::LABEL_FORMATS['thermal_40x30'];

        return [
            'format' => $this->format,
            'width' => $w,
            'height' => $h,
            'cols' => $cols,
            'rows' => $rows,
            'skip' => $cols ? max(0, min($cols * $rows - 1, $this->skip)) : 0,
            'offset_top' => $this->offset_top,
            'offset_left' => $this->offset_left,
            'fields' => $this->fields,
            'shop' => $settings->shop_name_title_one ?: config('app.name'),
            'currency' => $settings->currency ?: 'Ks',
            'labels' => collect($this->lines)
                ->filter(fn ($l) => $l['qty'] > 0 && $l['barcode'])
                ->map(fn ($l) => [
                    'name' => $l['name'],
                    'variant' => $l['variant'] ?? '',
                    'code' => $l['code'],
                    'barcode' => $l['barcode'],
                    'price' => $l['price'],
                    'qty' => $l['qty'],
                ])->values()->all(),
        ];
    }

    public function render()
    {
        $withBarcode = collect($this->lines)->filter(fn ($l) => $l['barcode']);

        return view('livewire.labels', [
            'formats' => Setting::LABEL_FORMATS,
            'fieldLabels' => Setting::LABEL_FIELDS,
            'total' => $withBarcode->sum('qty'),
            'missing' => collect($this->lines)->whereNull('barcode')->count(),
            'sheet' => $this->sheet(),
        ]);
    }
}
