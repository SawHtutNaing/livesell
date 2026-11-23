<?php

namespace App\Livewire\Reports;

use App\Models\Category;
use App\Models\Item;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Dead stock (မရောင်းရတဲ့ ပစ္စည်း): items still in stock that have not sold for N days,
 * and how much money (at cost) is sitting in them.
 */
#[Layout('layouts.app')]
class DeadStockReport extends Component
{
    use WithPagination;

    public const PERIODS = [30, 60, 90, 180, 365];

    #[Url]
    public int $days = 60;

    #[Url]
    public ?int $categoryId = null;

    #[Url]
    public string $search = '';

    #[Url]
    public string $sort = 'value'; // value | days | stock

    public function updating($name): void
    {
        if (in_array($name, ['days', 'categoryId', 'search', 'sort'], true)) {
            $this->resetPage();
        }
    }

    public function resetFilters(): void
    {
        $this->reset(['days', 'categoryId', 'search', 'sort']);
        $this->resetPage();
    }

    /**
     * Items in stock whose last sale (or, if never sold, the day they came in) is before the cut-off.
     */
    private function query()
    {
        $days = in_array($this->days, self::PERIODS, true) ? $this->days : 60;
        $cutoff = now()->subDays($days)->startOfDay();

        return \App\Support\Inventory::query()->with('category')
            ->where('item_unit.left_stock', '>', 0)
            ->whereRaw("COALESCE((SELECT MAX(invoices.received_date) FROM invoice_items JOIN invoices ON invoices.id = invoice_items.invoice_id WHERE invoice_items.item_id = items.id AND invoice_items.unit_id = item_unit.unit_id AND invoices.invoice_type = 'sell'), items.input_date, items.created_at) < ?", [$cutoff])
            ->when($this->categoryId, fn ($q) => $q->where('items.category_id', $this->categoryId))
            ->when($this->search !== '', fn ($q) => $q->where(fn ($q) => $q->where('items.name', 'like', "%{$this->search}%")->orWhere('items.code', 'like', "%{$this->search}%")));
    }

    public function render()
    {
        $base = $this->query();

        $all = (clone $base)->get();
        $totals = (object) ['items' => $all->count(), 'pieces' => \App\Support\Inventory::totals($base),
            'value' => \App\Support\Inventory::value($base), 'never' => $all->whereNull('last_sold_at')->count()];
        $rows = match ($this->sort) {
            'days' => $base->orderByRaw('COALESCE(last_sold_at, items.input_date, items.created_at) asc'),
            'stock' => $base->orderByDesc('item_unit.left_stock'),
            default => $base->orderByRaw('item_unit.left_stock * item_unit.cost_price desc'),
        };
        $items = $rows->orderBy('items.id')->orderBy('item_unit.id')->paginate(25);
        $today = now()->startOfDay();
        $items->getCollection()->transform(function ($item) use ($today) {
            $since = $item->last_sold_at ? Carbon::parse($item->last_sold_at) : ($item->input_date ?? $item->created_at);
            $item->idle_since = $since;
            $item->idle_days = $since ? (int) Carbon::parse($since)->startOfDay()->diffInDays($today) : null;
            $item->stock_value = round($item->left_stock * (float) $item->each_price, 2);

            return $item;
        });

        return view('livewire.reports.dead-stock-report', [
            'items' => $items,
            'totals' => $totals,
            'categories' => Category::orderBy('name')->get(['id', 'name']),
        ]);
    }
}
