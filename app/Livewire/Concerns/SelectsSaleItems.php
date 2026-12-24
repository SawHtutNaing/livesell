<?php

namespace App\Livewire\Concerns;

use App\Models\Invoice;
use App\Models\Item;
use App\Models\ItemVariant;
use App\Models\Unit;
use App\Support\Stock;

trait SelectsSaleItems
{
    public string $scanCode = '';

    // Writing derived totals into invoiceItems makes Livewire replace the whole array,
    // including prices typed while the previous request was in flight.
    protected function saleLineTotal(array $line): float
    {
        return is_numeric($line['price'] ?? null) && is_numeric($line['quantity'] ?? null)
            ? round((float) $line['price'] * (float) $line['quantity'], 2) : 0.0;
    }

    protected function saleSubtotal(): float
    {
        return array_sum(array_map($this->saleLineTotal(...), $this->invoiceItems));
    }

    /** Both the camera and keyboard scanners submit through the same sale form action. */
    private function scanSaleItem(?Invoice $sale = null): void
    {
        $code = trim($this->scanCode);
        $this->scanCode = '';
        $this->resetErrorBag('scanCode');
        if ($code === '') {
            return;
        }

        $scanned = Item::findVariantByScan($code);
        $item = $scanned?->item;
        if (! $item) {
            $this->addError('scanCode', __('No item with barcode or code ":code".', ['code' => $code]));
            return;
        }

        // The item's own code leaves a size choice open. A specific barcode selects the size.
        $variant = $item->has_variants && $scanned->is_default ? null : $scanned;
        $available = $this->saleStock($item, $variant, $sale);
        $onSale = $variant
            ? (Stock::piecesByVariant($this->invoiceItems)[$item->id . ':' . $variant->id] ?? 0)
            : (Stock::piecesByItem($this->invoiceItems)[$item->id] ?? 0);
        if (! $item->is_service && $onSale + 1 > $available) {
            $name = trim($item->name . ' ' . ($variant?->label ?? ''));
            $this->addError('scanCode', $available < 1
                ? __(':item is out of stock.', ['item' => $name])
                : __('Only :n pcs of :item in stock.', ['n' => $available, 'item' => $name]));
            return;
        }

        $units = $this->unitChoices($item, $variant);
        $unitId = $this->saleUnitId($item, $units);
        foreach ($this->invoiceItems as $i => $line) {
            if ($variant && (int) $line['item_id'] === $item->id && (int) $line['unit_id'] === $unitId
                && (int) ($line['item_variant_id'] ?? 0) === $variant->id) {
                // Repeated scans must preserve the seller's manual price.
                $this->invoiceItems[$i]['quantity'] = (int) $line['quantity'] + 1;
                $this->calculateTotals();
                $this->dispatch('scanned');
                return;
            }
        }

        $index = collect($this->invoiceItems)->search(fn ($line) => empty($line['item_id']));
        if ($index === false) {
            $this->addItem();
            $index = array_key_last($this->invoiceItems);
        }
        $this->invoiceItems[$index]['quantity'] = 1;
        $this->fillSaleItem($index, $item, $variant, $units, $unitId, $available);
        $this->dispatch('scanned');
    }

    private function selectSaleItem($index, $itemId, $variantId, ?Invoice $sale = null): void
    {
        if (! isset($this->invoiceItems[$index])) {
            return;
        }
        $item = Item::with('unitPrices.unit')->find($itemId);
        if (! $item) {
            return;
        }
        $variant = $item->has_variants
            ? ($variantId ? $item->variants()->find($variantId) : null)
            : $item->defaultVariant();
        $units = $this->unitChoices($item, $variant);
        $this->fillSaleItem($index, $item, $variant, $units, $this->saleUnitId($item, $units), $this->saleStock($item, $variant, $sale));
    }

    private function saleStock(Item $item, ?ItemVariant $variant, ?Invoice $sale): int
    {
        $available = $item->has_variants && $variant ? $variant->left_stock : $item->left_stock;
        // An existing sale already deducted its original lines from stock.
        $reserved = $sale?->items()->where('item_id', $item->id)
            ->when($variant, fn ($query) => $query->where('item_variant_id', $variant->id))
            ->sum('quantity');

        return (int) $available + (int) $reserved;
    }

    private function saleUnitId(Item $item, array $units): int
    {
        // Sizes use the retail-first ordering from unitChoices.
        if ($item->has_variants && $units) {
            return (int) $units[0]['unit_id'];
        }

        return (int) ($item->unitPrices->sortBy('price')->first()?->unit_id ?? Unit::firstOrCreate(['name' => 'Pcs'])->id);
    }

    private function fillSaleItem(int $index, Item $item, ?ItemVariant $variant, array $units, int $unitId, int $available): void
    {
        $prices = $item->referencePrices();
        $price = $item->has_variants && $variant ? $units[0]['price'] ?? '' : $prices['retail'] ?? '';
        $this->invoiceItems[$index] = array_replace($this->invoiceItems[$index], [
            'item_id' => $item->id,
            'item_variant_id' => $variant?->id,
            'variant_label' => $variant?->label ?? '',
            'variants' => $this->variantChoices($item),
            'is_service' => (bool) $item->is_service,
            'reference_prices' => $prices,
            'stock' => $available,
            'search' => $item->name . ' (' . $item->code . ')',
            'searchResults' => [],
            'availableUnits' => $units,
            'unit_id' => $unitId,
            'unit_name' => 'Pcs',
            'price' => $price,
        ]);
        $this->calculateTotals();
    }
}
