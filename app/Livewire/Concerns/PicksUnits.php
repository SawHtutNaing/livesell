<?php
namespace App\Livewire\Concerns;

use App\Models\Item;
use App\Models\ItemUnit;
use App\Support\ItemSizes;

trait PicksUnits
{
    protected function unitChoices(Item $item): array
    {
        return $item->unitPrices()->with('unit')->get()->map(fn ($row) => [
            'unit_id' => $row->unit_id, 'unit_name' => $row->unit->name,
            'price' => (float) $row->price, 'medium_price' => $row->medium_price,
            'wholesale_price' => $row->wholesale_price, 'special_price' => $row->special_price,
            'stock' => $row->left_stock,
        ])->all();
    }

    protected function dropEmptyLines(): bool
    {
        $this->invoiceItems = array_values(array_filter($this->invoiceItems, fn ($l) => ! empty($l['item_id'])));
        if (! $this->invoiceItems) {
            $this->addError('invoiceItems', __('Add at least one item.'));
            return false;
        }
        $this->calculateTotals();
        return true;
    }

    protected function lineAttributes(): array
    {
        return ['invoiceItems.*.item_id' => __('Item'), 'invoiceItems.*.unit_id' => __('Unit'),
            'invoiceItems.*.price_level' => __('Price level'), 'invoiceItems.*.quantity' => __('Quantity'),
            'invoiceItems.*.price' => __('Price')];
    }

    public function selectItemUnit($index, $unitId): void
    {
        $row = ItemUnit::where('item_id', $this->invoiceItems[$index]['item_id'] ?? 0)->where('unit_id', $unitId)->with('unit')->first();
        $line = &$this->invoiceItems[$index];
        $line['unit_id'] = $row?->unit_id;
        $line['unit_name'] = $row?->unit->name ?? '';
        $line['stock'] = $row?->left_stock ?? 0;
        $line['price_level'] = 'retail';
        unset($line);
        $this->selectPriceLevel($index, 'retail');
    }

    public function selectPriceLevel($index, $level): void
    {
        if (! isset(ItemSizes::LEVELS[$level])) { return; }
        $line = &$this->invoiceItems[$index];
        $row = ItemUnit::where('item_id', $line['item_id'] ?? 0)->where('unit_id', $line['unit_id'] ?? 0)->first();
        $price = $row?->priceFor($level);
        $line['price_level'] = $level;
        $line['price'] = $price ?? 0;
        $line['total'] = (int) $line['quantity'] * (float) $line['price'];
        unset($line);
        $this->calculateTotals();
    }
}
