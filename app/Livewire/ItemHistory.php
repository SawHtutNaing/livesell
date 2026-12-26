<?php

namespace App\Livewire;

use App\Models\InvoiceItem;
use App\Models\Item;
use App\Models\ItemLog;
use App\Support\Permissions;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

class ItemHistory extends Component
{
    private const PAGE_SIZE = 20;

    public string $supplierFilter = '';

    #[Locked]
    public ?int $historyItemId = null;

    #[Locked]
    public string $itemName = '';

    #[Locked]
    public array $referencePrices = ['retail' => null, 'wholesale' => null];

    #[Locked]
    public string $tab = 'purchase';

    #[Locked]
    public array $rows = [];

    #[Locked]
    public bool $hasMore = false;

    #[Locked]
    public ?int $lastId = null;

    #[On('open-item-history')]
    public function open(int $itemId): void
    {
        Permissions::authorize('invoices.create');
        $item = Item::findOrFail($itemId);
        $this->historyItemId = $item->id;
        $this->itemName = $item->name;
        $this->referencePrices = $item->referencePrices();
        $this->tab = 'purchase';
        $this->supplierFilter = '';
        $this->reloadRows();
    }

    public function switchTab(string $tab): void
    {
        Permissions::authorize('invoices.create');
        abort_unless(in_array($tab, ['purchase', 'sell'], true), 422);
        if ($this->historyItemId === null || $this->tab === $tab) {
            return;
        }
        $this->tab = $tab;
        $this->supplierFilter = '';
        $this->reloadRows();
    }

    public function updatedSupplierFilter(): void
    {
        if ($this->historyItemId && $this->tab === 'purchase') {
            $this->reloadRows();
        }
    }

    private function reloadRows(): void
    {
        $this->rows = [];
        $this->lastId = null;
        $this->hasMore = true;
        $this->loadMore();
    }

    public function loadMore(): void
    {
        Permissions::authorize('invoices.create');
        if ($this->historyItemId === null || ! $this->hasMore) {
            return;
        }
        Item::findOrFail($this->historyItemId);
        $query = $this->tab === 'purchase'
            ? ItemLog::with('supplier', 'purchaseItem.purchase.supplier')->where('item_id', $this->historyItemId)
                ->where('type', 'in')->forStockSupplier($this->supplierFilter)
            : InvoiceItem::with('invoice:id,created_at,received_date')
                ->where('item_id', $this->historyItemId)
                ->whereHas('invoice', fn ($invoice) => $invoice->where('invoice_type', 'sell'));

        $page = $query->when($this->lastId, fn ($query) => $query->where('id', '<', $this->lastId))
            ->orderByDesc('id')->limit(self::PAGE_SIZE + 1)->get();
        $this->hasMore = $page->count() > self::PAGE_SIZE;
        $page = $page->take(self::PAGE_SIZE);
        foreach ($page as $entry) {
            $date = $this->tab === 'sell' ? ($entry->invoice?->created_at ?? $entry->created_at) : $entry->created_at;
            $this->rows[] = [
                'id' => $entry->id,
                'quantity' => (int) $entry->quantity,
                'price' => (float) $entry->each_price,
                'baht_exchange_rate' => $this->tab === 'purchase' && $entry->baht_exchange_rate !== null ? (string) $entry->baht_exchange_rate : null,
                'supplier_name' => $this->tab === 'purchase' ? $entry->stockSupplierName() : null,
                'date' => $date?->format('d/m/Y H:i') ?? '—',
            ];
            $this->lastId = $entry->id;
        }
    }

    public function close(): void
    {
        $this->reset(['historyItemId', 'itemName', 'referencePrices', 'rows', 'tab', 'hasMore', 'lastId', 'supplierFilter']);
    }

    public function render()
    {
        return view('livewire.item-history');
    }
}
