<?php

namespace App\Livewire;

use App\Models\Category;
use App\Models\Item;
use App\Models\ItemUnit;
use App\Models\Setting;
use App\Support\Bookshop;
use App\Support\Tenancy;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * The shop's website: anyone can search the books, see the price and whether one is in stock.
 */
#[Layout('layouts.public')]
class BookCatalog extends Component
{
    use WithPagination;

    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $language = '';

    #[Url(except: '')]
    public string $level = '';

    #[Url(as: 'category', except: '')]
    public string $categoryId = '';

    #[Url(except: false)]
    public bool $inStock = false;

    public function updating($name): void
    {
        if (in_array($name, ['search', 'language', 'level', 'categoryId', 'inStock'], true)) {
            $this->resetPage();
        }
    }

    public function clearFilters(): void
    {
        $this->reset(['search', 'language', 'level', 'categoryId', 'inStock']);
        $this->resetPage();
    }

    public function render()
    {
        $tenantId = Bookshop::tenantId();

        return Tenancy::runAs($tenantId, function () {
            $term = trim($this->search);

            $books = Item::query()
                ->with('category')
                ->when($term !== '', fn ($q) => $q->where(fn ($q) => $q
                    ->where('name', 'like', "%{$term}%")
                    ->orWhere('author', 'like', "%{$term}%")
                    ->orWhere('publisher', 'like', "%{$term}%")
                    ->orWhere('barcode', $term)
                    ->orWhere('code', $term)))
                ->when($this->language !== '', fn ($q) => $q->where('language', $this->language))
                ->when($this->level !== '', fn ($q) => $q->where('level', $this->level))
                ->when($this->categoryId !== '', fn ($q) => $q->where('category_id', (int) $this->categoryId))
                ->when($this->inStock, fn ($q) => $q->where('left_stock', '>', 0))
                ->orderByRaw('CASE WHEN left_stock > 0 THEN 0 ELSE 1 END')
                ->orderBy('name')
                ->paginate(24);

            $unitId = Bookshop::copyUnit()->id;
            $prices = ItemUnit::whereIn('item_id', $books->pluck('id'))->where('unit_id', $unitId)->pluck('price', 'item_id');
            $settings = Setting::query()->first();

            return view('livewire.book-catalog', [
                'books' => $books,
                'prices' => $prices,
                'categories' => Category::orderBy('name')->get(['id', 'name']),
                'languages' => Item::query()->whereNotNull('language')->distinct()->orderBy('language')->pluck('language'),
                'levels' => collect(Bookshop::LEVELS)->intersect(Item::query()->whereNotNull('level')->distinct()->pluck('level'))->values(),
                'shopName' => $settings?->shop_name_title_one ?: config('app.name'),
                'shopPhone' => $settings?->phone_number,
                'currency' => $settings?->currency ?: 'Ks',
                'total' => Item::count(),
            ])->title($settings?->shop_name_title_one ?: config('app.name'));
        });
    }
}
