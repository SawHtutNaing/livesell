<?php

namespace App\Livewire;

use App\Models\InvoiceItem;
use App\Models\Item;
use App\Models\ItemLog;
use App\Models\ItemVariant;
use App\Models\ItemVariantPrice;
use App\Models\PurchaseItem;
use App\Models\Setting;
use App\Support\Barcodes;
use App\Support\Permissions;
use App\Support\Stock;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * An item's sizes and/or colours (Items → Sizes / Colours). Each one has its own stock,
 * barcode, cost price and, if wanted, its own selling price per unit.
 */
#[Layout('layouts.app')]
class ItemVariants extends Component
{
    public Item $item;

    /** Sizes / colours picked to add */
    public array $pickSizes = [];
    public array $pickColors = [];
    public string $customSize = '';
    public string $customColor = '';

    /** @var array<int, array<string, mixed>> one per variant, keyed by variant id */
    public array $rows = [];

    public ?int $variantIdToRemove = null;

    public function mount(Item $item): void
    {
        Permissions::authorize('items.edit');
        $this->item = $item;
        $this->loadRows();
    }

    private function options(): array
    {
        return Setting::firstOrCreate([])->variantOptions();
    }

    private function loadRows(): void
    {
        $this->item->refresh();
        $this->rows = [];
        if (! $this->item->has_variants) {
            return;
        }

        $used = $this->usedVariantIds();
        foreach ($this->item->variants()->with('prices')->get() as $v) {
            // the item's own stock from before it had sizes: only while it still holds stock
            if ($v->is_default && $v->left_stock == 0) {
                continue;
            }
            $this->rows[$v->id] = [
                'id' => $v->id,
                'label' => $v->label,
                'size' => $v->size,
                'color' => $v->color,
                'is_default' => $v->is_default,
                'barcode' => (string) $v->barcode,
                'cost_price' => $v->cost_price === null ? '' : (string) (float) $v->cost_price,
                'prices' => $v->prices->mapWithKeys(fn ($p) => [$p->unit_id => (string) (float) $p->price])->all(),
                'stock' => (int) $v->left_stock,
                'stock_saved' => (int) $v->left_stock,
                'low_stock_alert' => $v->low_stock_alert === null ? '' : (string) $v->low_stock_alert,
                'active' => $v->active,
                'used' => in_array($v->id, $used, true),
            ];
        }
    }

    /** @return array<int, int> variants that appear on invoices, purchases or stock logs */
    private function usedVariantIds(): array
    {
        $ids = $this->item->variants()->pluck('id');

        return collect()
            ->merge(InvoiceItem::whereIn('item_variant_id', $ids)->distinct()->pluck('item_variant_id'))
            ->merge(PurchaseItem::whereIn('item_variant_id', $ids)->distinct()->pluck('item_variant_id'))
            ->merge(ItemLog::whereIn('item_variant_id', $ids)->distinct()->pluck('item_variant_id'))
            ->map(fn ($id) => (int) $id)->unique()->values()->all();
    }

    public function togglePick(string $type, string $value): void
    {
        $prop = $type === 'color' ? 'pickColors' : 'pickSizes';
        $list = $this->{$prop};
        $this->{$prop} = in_array($value, $list, true) ? array_values(array_diff($list, [$value])) : [...$list, $value];
    }

    public function addCustom(string $type): void
    {
        $prop = $type === 'color' ? 'customColor' : 'customSize';
        $value = trim($this->{$prop});
        if ($value !== '' && mb_strlen($value) <= 50) {
            $pick = $type === 'color' ? 'pickColors' : 'pickSizes';
            if (! in_array($value, $this->{$pick}, true)) {
                $this->{$pick}[] = $value;
            }
        }
        $this->{$prop} = '';
    }

    /**
     * Add every picked size × colour that the item does not have yet.
     */
    public function addCombinations(): void
    {
        Permissions::authorize('items.edit');
        $options = $this->options();
        $sizes = $options['size'] ? $this->pickSizes : [];
        $colors = $options['color'] ? $this->pickColors : [];

        if ($sizes === [] && $colors === []) {
            $this->addError('pick', __('Pick at least one size or colour.'));
            return;
        }

        $pairs = [];
        foreach ($sizes ?: [null] as $size) {
            foreach ($colors ?: [null] as $color) {
                $pairs[] = [$size, $color];
            }
        }

        $added = DB::transaction(function () use ($pairs) {
            $item = Item::lockForUpdate()->find($this->item->id);

            // First sizes for this item: what is in stock now stays on the item's default line
            if (! $item->has_variants) {
                $item->defaultVariant()->update(['left_stock' => (int) $item->left_stock]);
                $item->forceFill(['has_variants' => true])->save();
            }

            $position = (int) $item->variants()->max('position');
            $added = 0;
            foreach ($pairs as [$size, $color]) {
                $key = ItemVariant::key($size, $color);
                $variant = ItemVariant::where('item_id', $item->id)->where('option_key', $key)->first();
                if ($variant) {
                    $variant->active || $variant->update(['active' => true]);
                    continue;
                }
                ItemVariant::create(['item_id' => $item->id, 'size' => $size, 'color' => $color, 'position' => ++$position, 'left_stock' => 0]);
                $added++;
            }
            Stock::syncItem($item);

            return $added;
        });

        $this->pickSizes = $this->pickColors = [];
        $this->loadRows();
        $this->dispatch('swal:message', ['icon' => 'success', 'title' => __(':n added.', ['n' => $added])]);
    }

    /** Fill empty barcodes with new in-store ones. */
    public function generateBarcodes(): void
    {
        Permissions::authorize('items.edit');
        foreach ($this->rows as $id => $row) {
            if (trim((string) $row['barcode']) === '') {
                $variant = ItemVariant::find($id);
                $this->rows[$id]['barcode'] = Barcodes::generate($this->item, $variant);
            }
        }
    }

    public function save(): void
    {
        Permissions::authorize('items.edit');
        // Retail and wholesale price of each size (the two price levels)
        $units = \App\Support\ItemSizes::priceUnits(true)->pluck('id')->all();

        $rules = [];
        foreach ($this->rows as $id => $row) {
            $rules["rows.$id.barcode"] = ['nullable', 'string', 'max:64'];
            $rules["rows.$id.cost_price"] = ['nullable', 'numeric', 'min:0'];
            $rules["rows.$id.stock"] = ['required', 'integer', 'min:0', 'max:10000000'];
            $rules["rows.$id.low_stock_alert"] = ['nullable', 'integer', 'min:0'];
            foreach ($units as $unitId) {
                $rules["rows.$id.prices.$unitId"] = ['nullable', 'numeric', 'min:0'];
            }
        }
        $this->validate($rules, [], collect($this->rows)->flatMap(fn ($row, $id) => [
            "rows.$id.barcode" => __('Barcode') . ' (' . ($row['label'] ?: '—') . ')',
            "rows.$id.stock" => __('Stock') . ' (' . ($row['label'] ?: '—') . ')',
        ])->all());

        // Barcodes: unique within the list and in the shop
        $seen = [];
        foreach ($this->rows as $id => $row) {
            $code = trim((string) $row['barcode']);
            if ($code === '') {
                continue;
            }
            if (isset($seen[$code]) || Barcodes::taken($code, null, $id)) {
                $this->addError("rows.$id.barcode", __('This barcode is already used.'));
                return;
            }
            $seen[$code] = true;
        }

        DB::transaction(function () use ($units) {
            // A level a size has a price for: the item gets it too (so it can be picked when selling)
            foreach ($units as $unitId) {
                $prices = collect($this->rows)->map(fn ($r) => $r['prices'][$unitId] ?? '')->filter(fn ($p) => $p !== '' && $p !== null);
                if ($prices->isNotEmpty()) {
                    \App\Support\ItemSizes::ensureUnitPrice($this->item, (int) $unitId, (float) $prices->min());
                }
            }

            foreach ($this->rows as $id => $row) {
                $variant = ItemVariant::where('item_id', $this->item->id)->findOrFail($id);

                $variant->update([
                    'barcode' => trim((string) $row['barcode']) ?: null,
                    'cost_price' => $row['cost_price'] === '' || $row['cost_price'] === null ? null : round((float) $row['cost_price'], 2),
                    'low_stock_alert' => $row['low_stock_alert'] === '' || $row['low_stock_alert'] === null ? null : (int) $row['low_stock_alert'],
                    'active' => (bool) $row['active'],
                ]);

                foreach ($units as $unitId) {
                    $price = $row['prices'][$unitId] ?? '';
                    if ($price === '' || $price === null) {
                        ItemVariantPrice::where('item_variant_id', $variant->id)->where('unit_id', $unitId)->delete();
                    } else {
                        ItemVariantPrice::updateOrCreate(['item_variant_id' => $variant->id, 'unit_id' => $unitId], ['price' => round((float) $price, 2)]);
                    }
                }

                // A stock count typed here is kept in the item's log as stock in / out
                $diff = (int) $row['stock'] - (int) $variant->left_stock;
                if ($diff !== 0) {
                    ItemLog::create([
                        'item_id' => $this->item->id,
                        'item_variant_id' => $variant->id,
                        'user_id' => auth()->id(),
                        'type' => $diff > 0 ? 'in' : 'out',
                        'quantity' => abs($diff),
                        'each_price' => $variant->cost(),
                        'total_cost_price' => round(abs($diff) * $variant->cost(), 2),
                        'note' => __('Stock count: :label', ['label' => $variant->label ?: '—']),
                    ]);
                    Stock::move($this->item->id, $variant->id, $diff);
                }
            }
        });

        $this->loadRows();
        $this->dispatch('swal:message', ['icon' => 'success', 'title' => __('Saved.')]);
    }

    public function remove(int $variantId): void
    {
        Permissions::authorize('items.edit');
        $this->variantIdToRemove = $variantId;
        $this->dispatch('swal:confirm', [
            'title' => __('Remove this size / colour?'),
            'text' => __('If it was ever sold or bought, it is only switched off so old invoices still show it.'),
            'icon' => 'warning',
            'confirmButtonText' => __('Remove'),
            'onConfirm' => 'variantRemoveConfirmed',
        ]);
    }

    #[On('variantRemoveConfirmed')]
    public function removeConfirmed(): void
    {
        Permissions::authorize('items.edit');
        $variant = ItemVariant::where('item_id', $this->item->id)->findOrFail($this->variantIdToRemove);

        if ($variant->left_stock != 0) {
            $this->dispatch('swal:message', ['icon' => 'error', 'title' => __('Cannot delete'), 'text' => __('It still has :n in stock. Set its stock to 0 first.', ['n' => $variant->left_stock])]);
            return;
        }

        if ($variant->is_default || in_array($variant->id, $this->usedVariantIds(), true)) {
            $variant->update(['active' => false]);
        } else {
            $variant->delete();
        }

        // No sizes / colours left: the item works as a plain item again
        $item = $this->item->fresh();
        if (! $item->variants()->where('is_default', false)->where('active', true)->exists()) {
            $default = $item->defaultVariant();
            $item->forceFill(['has_variants' => false, 'left_stock' => (int) $item->variants()->sum('left_stock')])->save();
            $default->update(['active' => true]);
        }

        $this->variantIdToRemove = null;
        $this->loadRows();
        $this->dispatch('swal:message', ['icon' => 'success', 'title' => __('Removed.')]);
    }

    public function render()
    {
        $options = $this->options();
        $hasColors = $options['color'] || collect($this->rows)->contains(fn ($r) => $r['color'] !== null && $r['color'] !== '');
        $hasSizes = $options['size'] || collect($this->rows)->contains(fn ($r) => $r['size'] !== null && $r['size'] !== '');

        return view('livewire.item-variants', [
            'options' => $options,
            'showSize' => $hasSizes,
            'showColor' => $hasColors,
            'units' => (function () {
                $itemPrices = $this->item->unitPrices()->pluck('price', 'unit_id');
                return collect(\App\Support\ItemSizes::levelLabels(true))->map(fn ($label, $unitId) => (object) [
                    'unit_id' => $unitId, 'label' => $label, 'price' => $itemPrices[$unitId] ?? null,
                ])->values();
            })(),
            'total' => collect($this->rows)->sum(fn ($r) => (int) $r['stock']),
        ]);
    }
}
