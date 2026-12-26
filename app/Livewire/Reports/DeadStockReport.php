<?php

namespace App\Livewire\Reports;

use App\Models\Category;
use App\Models\Item;
use App\Models\Supplier;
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
    public string $supplierFilter = '';

    #[Url]
    public string $sort = 'value'; // value | days | stock

    public function updating($name): void
    {
        if (in_array($name, ['days', 'categoryId', 'supplierFilter', 'search', 'sort'], true)) {
            $this->resetPage();
        }
    }

    public function resetFilters(): void
    {
        $this->reset(['days', 'categoryId', 'supplierFilter', 'search', 'sort']);
        $this->resetPage();
    }

    /**
     * Items in stock whose last sale (or, if never sold, the day they came in) is before the cut-off.
     */
    private function query()
    {
        $days = in_array($this->days, self::PERIODS, true) ? $this->days : 60;
        $cutoff = now()->subDays($days)->startOfDay();

        $lastSold = DB::table('invoice_items')
            ->join('invoices', 'invoice_items.invoice_id', '=', 'invoices.id')
            ->whereColumn('invoice_items.item_id', 'items.id')
            ->where('invoices.invoice_type', 'sell')
            ->selectRaw('MAX(invoices.received_date)');

        $since = 'COALESCE(last_sold_at, items.input_date, items.created_at)';

        return Item::query()
            ->from(fn ($q) => $q->from('items')->select('items.*')->selectSub($lastSold, 'last_sold_at'), 'items')
            ->with('category', 'supplier')
            ->filterSupplier($this->supplierFilter)
            ->where('items.left_stock', '>', 0)
            ->whereRaw("$since < ?", [$cutoff])
            ->when($this->categoryId, fn ($q) => $q->where('items.category_id', $this->categoryId))
            ->when($this->search !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('items.name', 'like', "%{$this->search}%")
                ->orWhere('items.code', 'like', "%{$this->search}%")));
    }

    public function render()
    {
        $base = $this->query();

        $totals = DB::query()->fromSub((clone $base)->select('items.left_stock', 'items.each_price', 'last_sold_at'), 'd')
            ->selectRaw('COUNT(*) AS items, COALESCE(SUM(left_stock), 0) AS pieces, COALESCE(SUM(left_stock * each_price), 0) AS value, SUM(CASE WHEN last_sold_at IS NULL THEN 1 ELSE 0 END) AS never')
            ->first();

        $since = 'COALESCE(last_sold_at, items.input_date, items.created_at)';
        $rows = match ($this->sort) {
            'days' => $base->orderByRaw("$since asc"),
            'stock' => $base->orderByDesc('items.left_stock'),
            default => $base->orderByRaw('items.left_stock * items.each_price desc'),
        };

        $items = $rows->orderBy('items.id')->paginate(25);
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
            'suppliers' => Supplier::orderBy('name')->get(['id', 'name']),
            'categories' => Category::orderBy('name')->get(['id', 'name']),
        ]);
    }
}
