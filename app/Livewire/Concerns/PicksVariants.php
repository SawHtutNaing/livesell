<?php

namespace App\Livewire\Concerns;

use App\Models\Item;
use App\Models\ItemVariant;

/**
 * Invoice lines for items with sizes / colours: the seller picks one, and its own
 * stock and prices are used. Expects $this->invoiceItems lines with item_id, item_variant_id,
 * variant_label, variants, availableUnits, unit_id, price, quantity, total, stock.
 */
trait PicksVariants
{
    /** Sizes / colours that can be sold, for the picker. */
    protected function variantChoices(Item $item, ?int $keepVariantId = null): array
    {
        if (! $item->has_variants) {
            return [];
        }

        return $item->variants()
            ->where(fn ($q) => $q->where('active', true)->orWhere('id', $keepVariantId))
            ->get()
            ->filter(fn ($v) => ! $v->is_default || $v->left_stock > 0 || $v->id === $keepVariantId)
            ->map(fn ($v) => ['id' => $v->id, 'label' => $v->label ?: __('No size (stock from before)'), 'stock' => (int) $v->left_stock])
            ->values()->all();
    }

    /** Unit prices for the line: the variant's own price, else the item's. */
    protected function unitChoices(Item $item, ?ItemVariant $variant): array
    {
        $item->loadMissing('unitPrices.unit');
        $own = $variant ? $variant->prices()->pluck('price', 'unit_id') : collect();
        $levels = \App\Support\ItemSizes::levelLabels();   // retail first, then wholesale

        return $item->unitPrices
            ->sortBy(fn ($pivot) => isset($levels[$pivot->unit_id]) ? array_search($pivot->unit_id, array_keys($levels)) : 10 + $pivot->unit_id)
            ->map(fn ($pivot) => [
                'unit_id' => $pivot->unit_id,
                'unit_name' => $levels[$pivot->unit_id] ?? ($pivot->unit->name ?? ''),
                'price' => (float) ($own[$pivot->unit_id] ?? $pivot->price),
            ])->values()->all();
    }

    /**
     * Rows where no item was picked (an extra "+ Add item", a search left empty) are left out
     * when saving. False, with a message, when no item is left at all.
     */
    protected function dropEmptyLines(): bool
    {
        $lines = array_values(array_filter($this->invoiceItems, fn ($line) => ! empty($line['item_id'])));
        if ($lines === []) {
            $this->addError('invoiceItems', __('Add at least one item.'));
            return false;
        }
        if (count($lines) !== count($this->invoiceItems)) {
            $this->invoiceItems = $lines;
            $this->calculateTotals();
        }

        return true;
    }

    /** Names for the invoice line fields in error messages (instead of "invoiceItems.1.item_id"). */
    protected function lineAttributes(): array
    {
        return [
            'invoiceItems.*.item_id' => __('Item'),
            'invoiceItems.*.unit_id' => __('Price'),
            'invoiceItems.*.quantity' => __('Quantity'),
            'invoiceItems.*.price' => __('Price'),
            'invoiceItems.*.item_variant_id' => __('Size'),
        ];
    }

    /** A line without a price level yet gets the first one (retail). */
    protected function pickFirstUnit(int $index): void
    {
        $line = $this->invoiceItems[$index] ?? null;
        if ($line && empty($line['unit_id']) && ! empty($line['availableUnits'])) {
            $this->selectItemUnit($index, $line['availableUnits'][0]['unit_id']);
        }
    }

    public function selectVariant($index, $variantId): void
    {
        if (! isset($this->invoiceItems[$index]['item_id'])) {
            return;
        }
        $line = &$this->invoiceItems[$index];
        $item = Item::find($line['item_id']);
        $variant = $variantId ? ItemVariant::where('item_id', $item?->id)->find($variantId) : null;
        if (! $item || ! $variant) {
            $line['item_variant_id'] = null;
            $line['variant_label'] = '';
            return;
        }

        $line['item_variant_id'] = $variant->id;
        $line['variant_label'] = $variant->label;
        $line['stock'] = $variant->stock();
        $line['availableUnits'] = $this->unitChoices($item, $variant);

        // Keep the chosen level (retail / wholesale), at this size's price
        if ($line['unit_id']) {
            $unit = collect($line['availableUnits'])->firstWhere('unit_id', (int) $line['unit_id']);
            $line['price'] = $unit['price'] ?? $line['price'];
            $line['total'] = (float) $line['quantity'] * (float) $line['price'];
        }
        unset($line);
        $this->pickFirstUnit((int) $index);
        $this->calculateTotals();
    }
}
