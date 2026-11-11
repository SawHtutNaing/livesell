<?php

namespace App\Livewire;

use App\Support\Permissions;
use App\Support\TenantRule;
use App\Models\Item;
use App\Models\ItemLog;
use App\Models\Category;
use App\Models\Owner;
use Livewire\Component;
use Livewire\WithPagination;
use Illuminate\Support\Facades\DB;
use App\Support\Barcodes;
use Livewire\Attributes\Url;
use Livewire\WithFileUploads;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\ItemsExport;
use Illuminate\Support\Facades\Storage;

#[Layout('layouts.app')]
class Items extends Component
{
    use WithPagination;
    use WithFileUploads;

    // Editing state
    public $editing = null;
    public $itemIdToDelete;

    // Filters
    public $search = '';
    public $startDate = '';
    public $endDate = '';
    public $owner_id = null;
    #[Url(as: 'low')]
    public $lowStockOnly = false;

    // Form fields
    public $name = '';
    public $code = '';
    public $barcode = '';

    /** Sizes of this item: size (text), buy price, sell price, quantity — empty = no sizes */
    public array $sizes = [];

    /** Sell prices of an item without sizes (sizes have their own) */
    public $retail_price = '';
    public $medium_price = '';
    public $wholesale_price = '';

    /** Import from Excel */
    public bool $showImport = false;
    public $importFile = null;
    public array $importErrors = [];
    public $low_stock_alert = '';
    public $input_date = '';
    public $quantity = 1;
    public $category_id = null;
    public $owner_id_form = null;
    public $each_price = 0;
    public $total_cost_price = 0;
    public $image = null;

    public function mount()
    {
        $this->input_date = now()->format('Y-m-d');
    }

    public function render()
    {
        $items = Item::with('category', 'owner')
            ->where(function ($query) {
                $query->where('name', 'like', "%{$this->search}%")
                    ->orWhere('code', 'like', "%{$this->search}%")
                    ->orWhere('barcode', $this->search);
            })
            ->when($this->startDate && $this->endDate, function ($query) {
                $query->whereBetween('input_date', [$this->startDate, $this->endDate]);
            })
            ->when($this->owner_id, function ($query) {
                $query->where('owner_id', $this->owner_id);
            })
            ->when($this->lowStockOnly, fn ($query) => $query->lowStock())
            ->latest()
            ->paginate(10);

        $categories = Category::all();
        $owners = Owner::all();

        $variantOptions = \App\Models\Setting::firstOrCreate([])->variantOptions();

        return view('livewire.items', [
            'variantsOn' => $variantOptions['size'] || $variantOptions['color'],
            'priceUnits' => \App\Support\ItemSizes::priceUnits(),
            'items' => $items,
            'categories' => $categories,
            'owners' => $owners,
        ]);
    }

    /**
     * Fill the barcode field with a new in-store barcode (saved with the item).
     */
    public function generateBarcode(): void
    {
        Permissions::authorize($this->editing ? 'items.edit' : 'items.create');
        $this->barcode = Barcodes::generate($this->editing ?: null);
        $this->resetErrorBag('barcode');
    }

    public function generateMissingBarcodes(): void
    {
        Permissions::authorize('items.edit');
        $missing = Item::where(fn ($q) => $q->whereNull('barcode')->orWhere('barcode', ''))->count();
        if ($missing === 0) {
            $this->dispatch('swal:message', ['icon' => 'info', 'title' => __('Every item already has a barcode.')]);
            return;
        }

        $this->dispatch('swal:confirm', [
            'title' => __('Make barcodes for :n item(s)?', ['n' => $missing]),
            'text' => __('Items that already have a barcode are not changed.'),
            'icon' => 'question',
            'confirmButtonText' => __('Yes, make them'),
            'onConfirm' => 'generateMissingBarcodesConfirmed',
        ]);
    }

    #[On('generateMissingBarcodesConfirmed')]
    public function generateMissingBarcodesConfirmed(): void
    {
        Permissions::authorize('items.edit');
        $count = Barcodes::fillMissing();
        $this->dispatch('swal:message', ['icon' => 'success', 'title' => __('Barcodes made for :n item(s).', ['n' => $count])]);
    }

    public function updatingLowStockOnly(): void
    {
        $this->resetPage();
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
        $this->total_cost_price = (float)$this->quantity * (float)$this->each_price;
    }

    // ------------------------------------------------------------ Delete all items

    /** Shop admins only, and they must type DELETE to confirm. */
    public function deleteAll(): void
    {
        Permissions::authorize('items.delete');
        abort_unless(\Illuminate\Support\Facades\Gate::allows('manage-users'), 403);

        $count = Item::count();
        if ($count === 0) {
            $this->dispatch('swal:message', ['icon' => 'info', 'title' => __('There are no items to delete.')]);
            return;
        }

        $this->dispatch('swal:confirm', [
            'title' => __('Delete ALL :n items?', ['n' => number_format($count)]),
            'text' => __('Every item with its sizes, prices, stock and log is deleted, together with every sale, refund and purchase. Customers, suppliers, categories and expenses are kept. This cannot be undone.'),
            'icon' => 'warning',
            'confirmButtonText' => __('Yes, delete everything'),
            'requireText' => 'DELETE',
            'inputLabel' => __('Type DELETE to confirm'),
            'onConfirm' => 'deleteAllItemsConfirmed',
        ]);
    }

    #[\Livewire\Attributes\On('deleteAllItemsConfirmed')]
    public function deleteAllConfirmed(): void
    {
        Permissions::authorize('items.delete');
        abort_unless(\Illuminate\Support\Facades\Gate::allows('manage-users'), 403);

        $done = \App\Support\ItemCleaner::wipeAll();
        $this->resetForm();
        $this->resetPage();

        $this->dispatch('swal:message', [
            'icon' => 'success',
            'title' => __('All items deleted.'),
            'text' => __(':items items, :invoices invoices and :purchases purchases deleted.', [
                'items' => number_format($done['items']),
                'invoices' => number_format($done['invoices']),
                'purchases' => number_format($done['purchases']),
            ]),
            'timer' => 6000,
        ]);
    }

    // ------------------------------------------------------------ Excel import

    public function openImport(): void
    {
        Permissions::authorize('items.create');
        $this->reset(['importFile', 'importErrors']);
        $this->resetValidation('importFile');
        $this->showImport = true;
    }

    public function closeImport(): void
    {
        $this->reset(['showImport', 'importFile', 'importErrors']);
    }

    public function downloadSample()
    {
        Permissions::authorize('items.create');

        return Excel::download(new \App\Exports\ItemImportSample, 'items-import-sample.xlsx');
    }

    public function import(): void
    {
        Permissions::authorize('items.create');
        $this->importErrors = [];
        $this->validate(
            ['importFile' => ['required', 'file', 'mimes:xlsx,xls', 'max:5120']],
            [],
            ['importFile' => __('Excel file')]
        );

        try {
            $import = \App\Support\ItemImport::fromFile($this->importFile->getRealPath());
        } catch (\Throwable $e) {
            $this->importErrors = [__('This file cannot be read. Save it as .xlsx and try again.')];
            return;
        }

        if (! $import->check()) {
            $this->importErrors = $import->errors;
            $this->dispatch('swal:message', ['icon' => 'error', 'title' => __('Nothing was saved'), 'text' => __('Fix the rows below and upload again.')]);
            return;
        }

        $done = $import->save();
        $this->closeImport();
        $this->resetPage();
        $this->dispatch('swal:message', [
            'icon' => 'success',
            'title' => __('Import done'),
            'text' => __(':created new item(s), :updated updated, :sizes new size(s), :qty added to stock.', [
                'created' => $done['created'], 'updated' => $done['updated'], 'sizes' => $done['sizes'], 'qty' => number_format($done['quantity']),
            ]),
        ]);
    }

    public function export()
    {
        return Excel::download(new ItemsExport($this->search, $this->startDate, $this->endDate), 'items.xlsx');
    }

    private function getValidationRules(): array
    {
        $rules = [
            // Two items cannot have the same name in a shop
            'name' => ['required', 'string', 'max:255', TenantRule::unique('items', 'name')],
            'code' => ['required', 'string', 'max:50', TenantRule::unique('items', 'code')],
            'barcode' => ['nullable', 'string', 'max:64', TenantRule::unique('items', 'barcode')],
            'input_date' => 'nullable|date',
            'quantity' => 'required|integer|min:1',
            'category_id' => ['required', TenantRule::exists('categories')],
            'owner_id_form' => ['required', TenantRule::exists('owners')],
            'each_price' => 'required|numeric|min:0',
            'low_stock_alert' => 'nullable|integer|min:0|max:1000000',
            'image' => 'nullable|image|max:4096', // 4 MB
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
            $rules['retail_price'] = ['required', 'numeric', 'min:0'];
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

    // ------------------------------------------------------------ sizes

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

    /** Stock the item had before it was split into sizes (kept on its own line). */
    private function stockWithoutSize(): int
    {
        if (! $this->editing) {
            return 0;
        }

        return $this->editing->has_variants
            ? (int) $this->editing->variants()->where('is_default', true)->value('left_stock')
            : (int) $this->editing->left_stock;
    }

    /** Problems with the size rows that rules cannot see: the same size twice, a removed size still in stock. */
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

    /** Save the size rows of an item: create / update each, log stock changes, remove the ones taken off. */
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
        $this->syncQuantityFromSizes();
        $this->validate($this->getValidationRules(), [], [
            'sizes.*.size' => __('Size'),
            'sizes.*.cost' => __('Buy price'),
            'sizes.*.prices.*' => __('Sell price'),
            'sizes.*.stock' => __('Quantity'),
            'retail_price' => __('Retail price'),
            'medium_price' => __('Medium price'),
            'wholesale_price' => __('Wholesale price'),
        ]);
        if ($this->sizes && ! $this->checkSizes()) {
            return;
        }

        $data = [
            'name' => $this->name,
            'code' => $this->code,
            'barcode' => trim((string) $this->barcode) ?: null,
            'input_date' => $this->input_date,
            'quantity' => $this->quantity,
            'category_id' => $this->category_id,
            'owner_id' => $this->owner_id_form,
            'each_price' => $this->each_price,
            'total_cost_price' => $this->total_cost_price,
            'low_stock_alert' => $this->low_stock_alert === '' || $this->low_stock_alert === null ? null : (int) $this->low_stock_alert,
        ];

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
                    $this->saveSizes($item);
                    return;
                }

                $data['left_stock'] = $this->quantity;
                $item = Item::create($data);
                $this->saveItemPrices($item);

                ItemLog::create([
                    'item_id' => $item->id,
                    'user_id' => auth()->id(),
                    'type' => 'in',
                    'quantity' => $this->quantity,
                    'each_price' => $this->each_price,
                    'total_cost_price' => $this->total_cost_price,
                    'note' => 'Initial stock (item created)',
                ]);
            });

            $this->dispatch('swal:message', [
                'icon' => 'success',
                'title' => __('Item created successfully!'),
            ]);
        }

        $this->resetForm();
        $this->dispatch('item-saved');
    }

    /** Retail / wholesale price of an item without sizes. */
    private function saveItemPrices(Item $item): void
    {
        $levels = \App\Support\ItemSizes::priceUnits(true)->keyBy('level');
        foreach (array_keys(\App\Support\ItemSizes::LEVELS) as $level) {
            $price = $this->{$level . '_price'};
            \App\Support\ItemSizes::setUnitPrice($item, $levels[$level]->id, $price === '' || $price === null ? null : (float) $price);
        }
    }

    public function edit($itemId)
    {
        Permissions::authorize('items.edit');
        $item = Item::findOrFail($itemId);

        $this->editing = $item;
        $this->name = $item->name;
        $this->code = $item->code;
        $this->barcode = (string) $item->barcode;
        $this->low_stock_alert = $item->low_stock_alert === null ? '' : (string) $item->low_stock_alert;
        $this->input_date = $item->input_date ? $item->input_date->format('Y-m-d') : now()->format('Y-m-d');
        $this->quantity = $item->quantity;
        $this->category_id = $item->category_id;
        $this->owner_id_form = $item->owner_id;
        $this->each_price = $item->each_price;
        $this->total_cost_price = $item->total_cost_price;
        $this->image = null;

        $levels = \App\Support\ItemSizes::priceUnits(true)->keyBy('level');
        $own = $item->unitPrices()->pluck('price', 'unit_id');
        foreach (array_keys(\App\Support\ItemSizes::LEVELS) as $level) {
            $id = $levels[$level]->id;
            $this->{$level . '_price'} = isset($own[$id]) ? (string) (float) $own[$id] : '';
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

    public function delete($itemId)
    {
        Permissions::authorize('items.delete');
        $this->dispatch('swal:confirm', [
            'title' => __('Are you sure?'),
            'text' => __('You will not be able to recover this item!'),
            'icon' => 'warning',
            'confirmButtonText' => __('Yes, delete it!'),
            'onConfirm' => 'deleteConfirmed',
        ]);
        $this->itemIdToDelete = $itemId;
    }

    #[On('deleteConfirmed')]
    public function deleteConfirmed()
    {
        Permissions::authorize('items.delete');
        $item = Item::findOrFail($this->itemIdToDelete);

        // Deleting it would silently change purchases (and what is owed to suppliers)
        if (\App\Models\PurchaseItem::where('item_id', $item->id)->exists()) {
            $this->dispatch('swal:message', [
                'icon' => 'error',
                'title' => __('This item is on a purchase. Delete the purchase first.'),
            ]);
            return;
        }

        if ($item->image) {
            Storage::disk('public')->delete($item->image);
        }

        $item->delete();

        $this->dispatch('swal:message', [
            'icon' => 'success',
            'title' => __('Item deleted successfully!'),
        ]);
        $this->resetForm();
    }

    public function cancel()
    {
        $this->resetForm();
    }

    private function resetForm()
    {
        $this->reset([
            'editing',
            'name',
            'code',
            'barcode',
            'low_stock_alert',
            'input_date',
            'quantity',
            'category_id',
            'owner_id_form',
            'each_price',
            'total_cost_price',
            'image',
            'sizes',
            'retail_price',
            'medium_price',
            'wholesale_price',
        ]);

        $this->input_date = now()->format('Y-m-d');
        $this->quantity = 1;
    }
}
