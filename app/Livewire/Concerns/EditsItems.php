<?php

namespace App\Livewire\Concerns;

use App\Models\Item;
use App\Models\ItemAlias;
use App\Models\ItemLog;
use App\Support\Barcodes;
use App\Support\Permissions;
use App\Support\TenantRule;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

trait EditsItems
{
    public $editing = null;

    public $name = '';

    public bool $is_service = false;

    public $code = '';

    public $barcode = '';

    public array $sizes = [];

    public $retail_price = '';

    public $medium_price = '';

    public $wholesale_price = '';

    public $low_stock_alert = '';

    public $input_date = '';

    public $quantity = 1;

    public $category_id = null;

    public $supplier_id = null;

    public $each_price = 0;

    public $total_cost_price = 0;

    public $image = null;

    public array $aliases = [];

    public string $newAlias = '';

    public function generateBarcode(): void
    {
        Permissions::authorize($this->editing ? 'items.edit' : 'items.create');
        $this->barcode = Barcodes::generate($this->editing ?: null);
        $this->resetErrorBag('barcode');
    }

    public function updatedQuantity($value)
    {
        $this->calculateTotalCost();
    }

    public function updatedEachPrice($value)
    {
        $this->calculateTotalCost();
    }

    private function calculateTotalCost()
    {
        $this->total_cost_price = max(0, (float) $this->quantity) * max(0, (float) $this->each_price);
    }

    private function getValidationRules(): array
    {
        $rules = [
            // Two items cannot have the same name in a shop
            'name' => ['required', 'string', 'max:255', TenantRule::unique('items', 'name')],
            'code' => ['required', 'string', 'max:50', TenantRule::unique('items', 'code')],
            'barcode' => ['nullable', 'string', 'max:64', TenantRule::unique('items', 'barcode')],
            'input_date' => 'nullable|date',
            'is_service' => 'boolean',
            'quantity' => $this->is_service ? 'nullable|integer|min:0' : 'required|integer|min:0',
            'category_id' => ['required', TenantRule::exists('categories')],
            'supplier_id' => ['nullable', 'integer', TenantRule::exists('suppliers')],
            'each_price' => 'required|numeric|min:0',
            'low_stock_alert' => 'nullable|integer|min:0|max:1000000',
            'image' => 'nullable|image|max:4096', // 4 MB
            'aliases' => ['array', 'max:30', function ($attribute, $value, $fail) {
                if (! is_array($value)) {
                    return;
                }
                if (! array_is_list($value)) {
                    $fail(__('Add aliases as individual list entries.'));

                    return;
                }
                $seen = [];
                foreach ($value as $alias) {
                    if (! is_string($alias)) {
                        continue;
                    }
                    $key = ItemAlias::normalize($alias);
                    if (isset($seen[$key])) {
                        $fail(__('This alias is already in the list.'));

                        return;
                    }
                    $seen[$key] = true;
                }
            }],
            'aliases.*' => ['required', 'string', 'max:120', 'regex:/^[^\x00-\x1F\x7F]+$/u'],
        ];

        if ($this->editing) {
            $rules['name'] = ['required', 'string', 'max:255', TenantRule::unique('items', 'name')->ignore($this->editing->id)];
            $rules['code'] = ['required', 'string', 'max:50', TenantRule::unique('items', 'code')->ignore($this->editing->id)];
            $rules['barcode'] = ['nullable', 'string', 'max:64', TenantRule::unique('items', 'barcode')->ignore($this->editing->id)];
        }

        // nor the barcode of a size / colour
        $rules['barcode'][] = function ($attribute, $value, $fail) {
            if (trim((string) $value) !== '' && \App\Models\ItemVariant::where('barcode', trim($value))->exists()) {
                $fail(__('This barcode is already used by a size or colour.'));
            }
        };

        // Without sizes: the item's retail price (medium and wholesale optional)
        if (! $this->sizes) {
            $rules['retail_price'] = ['nullable', 'numeric', 'min:0'];
            $rules['medium_price'] = ['nullable', 'numeric', 'min:0'];
            $rules['wholesale_price'] = ['nullable', 'numeric', 'min:0'];
        }

        // With sizes: each size has its own buy / sell price and quantity, the item's quantity is their total
        if ($this->sizes) {
            $rules['quantity'] = 'nullable';
            $rules['sizes.*.size'] = ['required', 'string', 'max:50'];
            $rules['sizes.*.cost'] = ['nullable', 'numeric', 'min:0'];
            $rules['sizes.*.prices.*'] = ['nullable', 'numeric', 'min:0'];
            $rules['sizes.*.stock'] = ['required', 'integer', 'min:0', 'max:1000000'];
        }

        return $rules;
    }

    public function addSize(): void
    {
        $prices = \App\Support\ItemSizes::priceUnits(true)->mapWithKeys(fn ($u) => [$u->id => ''])->all();
        // a new size starts with the prices of the size above it
        if ($last = end($this->sizes)) {
            $prices = array_replace($prices, array_intersect_key($last['prices'] ?? [], $prices));
        }
        $this->sizes[] = ['id' => null, 'size' => '', 'color' => null, 'cost' => (string) ($last['cost'] ?? ($this->each_price ?: '')), 'prices' => $prices, 'stock' => '0', 'stock_saved' => 0];
    }

    public function removeSize(int $index): void
    {
        unset($this->sizes[$index]);
        $this->sizes = array_values($this->sizes);
        $this->syncQuantityFromSizes();
    }

    public function updatedSizes(): void
    {
        $this->syncQuantityFromSizes();
    }

    private function syncQuantityFromSizes(): void
    {
        if ($this->sizes) {
            $this->quantity = collect($this->sizes)->sum(fn ($s) => (int) $s['stock']) + $this->stockWithoutSize();
            $this->calculateTotalCost();
        }
    }

    private function stockWithoutSize(): int
    {
        if (! $this->editing) {
            return 0;
        }

        return $this->editing->has_variants
            ? (int) $this->editing->variants()->where('is_default', true)->value('left_stock')
            : (int) $this->editing->left_stock;
    }

    private function checkSizes(): bool
    {
        $seen = [];
        foreach ($this->sizes as $i => $row) {
            $key = \App\Models\ItemVariant::key($row['size'], $row['color'] ?? null);
            if (isset($seen[$key])) {
                $this->addError("sizes.$i.size", __('This size is already in the list.'));

                return false;
            }
            $seen[$key] = true;

            if (! collect($row['prices'] ?? [])->contains(fn ($p) => $p !== '' && $p !== null)) {
                $this->addError("sizes.$i.prices", __('Write at least one sell price.'));

                return false;
            }
        }

        if ($this->editing) {
            $kept = array_filter(array_column($this->sizes, 'id'));
            $removed = $this->editing->variants()->where('is_default', false)->where('active', true)->whereNotIn('id', $kept)->get();
            foreach ($removed as $variant) {
                if ($variant->left_stock != 0) {
                    $this->addError('sizes', __(':size still has :n in stock. Set it to 0 before removing it.', ['size' => $variant->label, 'n' => $variant->left_stock]));

                    return false;
                }
            }
        }

        return true;
    }

    private function saveSizes(Item $item): void
    {
        // First sizes for this item: stock it already has stays on its own "no size" line
        if (! $item->has_variants) {
            $item->defaultVariant()->update(['left_stock' => (int) $item->left_stock]);
            $item->forceFill(['has_variants' => true])->save();
        }

        // Each price level (unit) used by a size: the item gets it too, at its lowest price
        $filled = fn ($p) => $p !== '' && $p !== null;
        $unitIds = collect($this->sizes)->flatMap(fn ($s) => array_keys(array_filter($s['prices'] ?? [], $filled)))->unique();
        foreach ($unitIds as $unitId) {
            $lowest = collect($this->sizes)->map(fn ($s) => $s['prices'][$unitId] ?? '')->filter($filled)->min();
            \App\Support\ItemSizes::setUnitPrice($item, (int) $unitId, (float) $lowest);
        }

        $kept = [];
        $position = (int) $item->variants()->max('position');
        foreach ($this->sizes as $row) {
            $variant = $row['id'] ? \App\Models\ItemVariant::where('item_id', $item->id)->find($row['id']) : null;
            $fields = [
                'size' => trim($row['size']),
                'color' => $row['color'] ?? null,
                'cost_price' => $row['cost'] === '' || $row['cost'] === null ? null : round((float) $row['cost'], 2),
                'active' => true,
            ];
            if ($variant) {
                $variant->update($fields);
            } else {
                // a size added again after it was switched off comes back
                $variant = \App\Models\ItemVariant::where('item_id', $item->id)->where('option_key', \App\Models\ItemVariant::key($fields['size'], $fields['color']))->first();
                $variant ? $variant->update($fields) : $variant = \App\Models\ItemVariant::create($fields + ['item_id' => $item->id, 'left_stock' => 0, 'position' => ++$position]);
            }
            $kept[] = $variant->id;

            // Its price for each level; an empty one uses the item's price for that level
            foreach ($row['prices'] ?? [] as $unitId => $price) {
                if ($filled($price)) {
                    \App\Models\ItemVariantPrice::updateOrCreate(['item_variant_id' => $variant->id, 'unit_id' => (int) $unitId], ['price' => round((float) $price, 2)]);
                } else {
                    \App\Models\ItemVariantPrice::where('item_variant_id', $variant->id)->where('unit_id', (int) $unitId)->delete();
                }
            }

            // Quantity typed here: the difference goes into the item's log as stock in / out
            $diff = (int) $row['stock'] - (int) $variant->fresh()->left_stock;
            if ($diff !== 0) {
                ItemLog::create([
                    'item_id' => $item->id,
                    'item_variant_id' => $variant->id,
                    'supplier_id' => ! $this->editing && $diff > 0 ? $item->supplier_id : null,
                    'user_id' => auth()->id(),
                    'type' => $diff > 0 ? 'in' : 'out',
                    'quantity' => abs($diff),
                    'each_price' => $variant->cost(),
                    'total_cost_price' => round(abs($diff) * $variant->cost(), 2),
                    'note' => __('Stock count: :label', ['label' => $variant->label]),
                ]);
                \App\Support\Stock::move($item->id, $variant->id, $diff);
            }
        }

        // Sizes taken off the list (they have no stock, checked before saving)
        foreach ($item->variants()->where('is_default', false)->whereNotIn('id', $kept)->get() as $gone) {
            $used = \App\Models\InvoiceItem::where('item_variant_id', $gone->id)->exists()
                || \App\Models\PurchaseItem::where('item_variant_id', $gone->id)->exists()
                || ItemLog::where('item_variant_id', $gone->id)->exists();
            $used ? $gone->update(['active' => false]) : $gone->delete();
        }

        \App\Support\Stock::syncItem($item->fresh());
    }

    public function save()
    {
        Permissions::authorize($this->editing ? 'items.edit' : 'items.create');
        if ($this->editing && $this->is_service !== (bool) $this->editing->is_service
            && ($this->editing->left_stock > 0 || $this->editing->logs()->exists() || $this->editing->invoiceItems()->exists()
                || \App\Models\PurchaseItem::where('item_id', $this->editing->id)->exists())) {
            $this->addError('is_service', __('Create a separate service item for an item that already has stock or transactions.'));
            return;
        }
        if ($this->is_service) {
            $this->supplier_id = null;
            $this->quantity = 0;
            $this->each_price = 0;
            $this->total_cost_price = 0;
            $this->low_stock_alert = null;
            $this->sizes = [];
        }
        if (trim($this->newAlias) !== '' && ! $this->addAlias()) {
            return;
        }
        $this->syncQuantityFromSizes();
        if (in_array($this->quantity, [0, '0'], true) && blank($this->each_price)) {
            $this->each_price = 0;
        }
        $this->validate($this->getValidationRules(), [], [
            'supplier_id' => __('Supplier'),
            'sizes.*.size' => __('Size'),
            'sizes.*.cost' => __('Buy price'),
            'sizes.*.prices.*' => __('Sell price'),
            'sizes.*.stock' => __('Quantity'),
            'retail_price' => __('Retail price'),
            'medium_price' => __('Medium price'),
            'wholesale_price' => __('Wholesale price'),
            'aliases' => __('Item aliases'),
            'aliases.*' => __('Alias'),
            'newAlias' => __('Alias'),
        ]);
        if ($this->editing && ! $this->editing->has_variants && ! $this->sizes
            && $this->quantity < $this->editing->quantity && $this->editing->quantity - $this->quantity > $this->editing->left_stock) {
            $this->addError('quantity', __('Not enough stock available. Only :n left.', ['n' => $this->editing->left_stock]));
            return;
        }
        if ($this->sizes && ! $this->checkSizes()) {
            return;
        }

        $data = [
            'name' => $this->name,
            'is_service' => $this->is_service,
            'code' => $this->code,
            'barcode' => trim((string) $this->barcode) ?: null,
            'input_date' => $this->input_date,
            'quantity' => $this->quantity,
            'category_id' => $this->category_id,
            'supplier_id' => $this->supplier_id === '' ? null : $this->supplier_id,
            'each_price' => $this->each_price,
            'total_cost_price' => $this->total_cost_price,
            'low_stock_alert' => $this->low_stock_alert === '' || $this->low_stock_alert === null ? null : (int) $this->low_stock_alert,
        ];

        if ($this->is_service) {
            $data['has_variants'] = false;
            $data['left_stock'] = 0;
        }

        if ($this->image && is_object($this->image)) {
            $data['image'] = $this->image->store('items', 'public');
        }

        if ($this->editing) {
            if ($this->image && is_object($this->image) && $this->editing->image) {
                Storage::disk('public')->delete($this->editing->image);
            }

            $quantityDifference = $this->quantity - $this->editing->quantity;

            DB::transaction(function () use ($data, $quantityDifference) {
                $this->editing->update($data);
                $this->editing->replaceAliases($this->aliases);
                if ($this->sizes) {
                    $this->saveSizes($this->editing->fresh());
                } else {
                    $this->saveItemPrices($this->editing);
                    if (! $this->editing->has_variants) {
                        \App\Support\Stock::move($this->editing->id, null, (int) $quantityDifference);
                    } // items whose sizes were all removed keep their stock per size line
                }
            });

            $this->dispatch('swal:message', [
                'icon' => 'success',
                'title' => __('Item updated successfully!'),
            ]);
        } else {
            DB::transaction(function () use ($data) {
                if ($this->sizes) {
                    // Stock comes in per size (logged there), the item itself starts at 0
                    $data['left_stock'] = 0;
                    $item = Item::create($data);
                    $item->replaceAliases($this->aliases);
                    $this->saveSizes($item);

                    return;
                }

                $data['left_stock'] = $this->quantity;
                $item = Item::create($data);
                $item->replaceAliases($this->aliases);
                $this->saveItemPrices($item);

                if (! $item->is_service && $item->quantity > 0) {
                    ItemLog::create([
                        'item_id' => $item->id,
                        'supplier_id' => $item->supplier_id,
                        'user_id' => auth()->id(),
                        'type' => 'in',
                        'quantity' => $this->quantity,
                        'each_price' => $this->each_price,
                        'total_cost_price' => $this->total_cost_price,
                        'note' => 'Initial stock (item created)',
                    ]);
                }
            });

            $this->dispatch('swal:message', [
                'icon' => 'success',
                'title' => __('Item created successfully!'),
            ]);
        }

        $this->resetForm();
        $this->dispatch('item-saved');
        $this->afterItemSaved();
    }

    private function saveItemPrices(Item $item): void
    {
        if (! $this->editing && collect([$this->retail_price, $this->medium_price, $this->wholesale_price])->every(fn ($price) => $price === '' || $price === null)) {
            return;
        }

        $levels = \App\Support\ItemSizes::priceUnits(true)->keyBy('level');
        foreach (array_keys(\App\Support\ItemSizes::LEVELS) as $level) {
            $price = $this->{$level.'_price'};
            \App\Support\ItemSizes::setUnitPrice($item, $levels[$level]->id, $price === '' || $price === null ? null : (float) $price);
        }
    }

    public function edit($itemId)
    {
        Permissions::authorize('items.edit');
        $item = Item::findOrFail($itemId);

        $this->editing = $item;
        $this->name = $item->name;
        $this->is_service = (bool) $item->is_service;
        $this->code = $item->code;
        $this->barcode = (string) $item->barcode;
        $this->low_stock_alert = $item->low_stock_alert === null ? '' : (string) $item->low_stock_alert;
        $this->input_date = $item->input_date ? $item->input_date->format('Y-m-d') : now()->format('Y-m-d');
        $this->quantity = $item->quantity;
        $this->category_id = $item->category_id;
        $this->supplier_id = $item->supplier_id;
        $this->each_price = $item->each_price;
        $this->total_cost_price = $item->total_cost_price;
        $this->image = null;
        $this->aliases = $item->aliases()->orderBy('id')->pluck('alias')->all();
        $this->newAlias = '';

        $levels = \App\Support\ItemSizes::priceUnits(true)->keyBy('level');
        $own = $item->unitPrices()->pluck('price', 'unit_id');
        foreach (array_keys(\App\Support\ItemSizes::LEVELS) as $level) {
            $id = $levels[$level]->id;
            $this->{$level.'_price'} = isset($own[$id]) ? (string) (float) $own[$id] : '';
        }

        // Its sizes: buy price, sell price (for the sizes' unit) and stock of each
        $this->sizes = [];
        if ($item->has_variants) {
            $units = \App\Support\ItemSizes::priceUnits(true);
            $itemPrices = $item->unitPrices()->pluck('price', 'unit_id');
            foreach ($item->variants()->with('prices')->where('is_default', false)->where('active', true)->orderBy('position')->get() as $v) {
                $prices = $units->mapWithKeys(function ($u) use ($v, $itemPrices) {
                    $p = $v->prices->firstWhere('unit_id', $u->id)?->price ?? $itemPrices[$u->id] ?? null;

                    return [$u->id => $p === null ? '' : (string) (float) $p];
                })->all();
                $this->sizes[] = [
                    'id' => $v->id,
                    'size' => (string) ($v->size ?? ''),
                    'color' => $v->color,
                    'cost' => $v->cost_price === null ? '' : (string) (float) $v->cost_price,
                    'prices' => $prices,
                    'stock' => (string) (int) $v->left_stock,
                    'stock_saved' => (int) $v->left_stock,
                ];
            }
        }
    }

    public function cancel()
    {
        $this->resetForm();
    }

    private function resetForm()
    {
        $this->reset([
            'editing',
            'is_service',
            'name',
            'code',
            'barcode',
            'low_stock_alert',
            'input_date',
            'quantity',
            'category_id',
            'supplier_id',
            'each_price',
            'total_cost_price',
            'image',
            'sizes',
            'retail_price',
            'medium_price',
            'wholesale_price',
            'aliases',
            'newAlias',
        ]);

        $this->resetValidation();
        $this->input_date = now()->format('Y-m-d');
        $this->quantity = 1;
    }

    public function addAlias(): bool
    {
        Permissions::authorize($this->editing ? 'items.edit' : 'items.create');
        $this->newAlias = trim($this->newAlias);
        $this->validate([
            'newAlias' => ['required', 'string', 'max:120', 'regex:/^[^\x00-\x1F\x7F]+$/u'],
            'aliases' => ['array', 'max:30'],
            'aliases.*' => ['required', 'string', 'max:120'],
        ], [], ['newAlias' => __('Alias'), 'aliases' => __('Item aliases'), 'aliases.*' => __('Alias')]);
        if (count($this->aliases) >= 30) {
            $this->addError('newAlias', __('You can add up to 30 aliases per item.'));

            return false;
        }
        $key = ItemAlias::normalize($this->newAlias);
        foreach ($this->aliases as $alias) {
            if (ItemAlias::normalize($alias) === $key) {
                $this->addError('newAlias', __('This alias is already in the list.'));

                return false;
            }
        }
        $this->aliases[] = $this->newAlias;
        $this->newAlias = '';
        $this->resetValidation('newAlias');

        return true;
    }

    public function removeAlias(int $index): void
    {
        Permissions::authorize($this->editing ? 'items.edit' : 'items.create');
        unset($this->aliases[$index]);
        $this->aliases = array_values($this->aliases);
        $this->resetValidation('aliases');
    }

    protected function afterItemSaved(): void {}
}
