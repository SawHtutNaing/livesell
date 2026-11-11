<?php

namespace App\Livewire;

use App\Models\Category;
use App\Models\InvoiceItem;
use App\Models\Item;
use App\Models\ItemUnit;
use App\Models\PurchaseItem;
use App\Support\Barcodes;
use App\Support\Bookshop;
use App\Support\Permissions;
use App\Support\TenantRule;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Books: title, author, publisher, language, level, ISBN, price and stock. No pictures.
 */
#[Layout('layouts.app')]
class Books extends Component
{
    use WithPagination;

    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $language = '';

    #[Url(as: 'category', except: '')]
    public string $categoryId = '';

    public bool $lowOnly = false;

    // Form
    public bool $showForm = false;
    public ?int $editingId = null;
    public string $title = '';
    public string $author = '';
    public string $publisher = '';
    public string $form_language = 'English';
    public string $level = '';
    public $published_year = '';
    public string $shelf = '';
    public $category_id = '';
    public string $barcode = '';
    public $cost = '';
    public $price = '';
    public $stock = 0;
    public $low_stock_alert = '';

    public ?int $deleteId = null;

    public function updating($name): void
    {
        if (in_array($name, ['search', 'language', 'categoryId', 'lowOnly'], true)) {
            $this->resetPage();
        }
    }

    public function create(): void
    {
        Permissions::authorize('items.create');
        $this->resetForm();
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        Permissions::authorize('items.edit');
        $book = Item::findOrFail($id);
        $this->resetForm();
        $this->editingId = $book->id;
        $this->title = $book->name;
        $this->author = (string) $book->author;
        $this->publisher = (string) $book->publisher;
        $this->form_language = (string) ($book->language ?: 'English');
        $this->level = (string) $book->level;
        $this->published_year = (string) $book->published_year;
        $this->shelf = (string) $book->shelf;
        $this->category_id = (string) $book->category_id;
        $this->barcode = (string) $book->barcode;
        $this->cost = (string) (float) $book->each_price;
        $this->price = (string) Bookshop::price($book);
        $this->stock = (int) $book->left_stock;
        $this->low_stock_alert = $book->low_stock_alert === null ? '' : (string) $book->low_stock_alert;
        $this->showForm = true;
    }

    public function closeForm(): void
    {
        $this->showForm = false;
        $this->resetForm();
    }

    private function resetForm(): void
    {
        $this->reset(['editingId', 'title', 'author', 'publisher', 'form_language', 'level', 'published_year', 'shelf',
            'category_id', 'barcode', 'cost', 'price', 'stock', 'low_stock_alert']);
        $this->resetErrorBag();
    }

    public function generateBarcode(): void
    {
        $this->barcode = Barcodes::generate($this->editingId ? Item::find($this->editingId) : null);
    }

    public function save(): void
    {
        Permissions::authorize($this->editingId ? 'items.edit' : 'items.create');

        $data = $this->validate([
            'title' => 'required|string|max:255',
            'author' => 'nullable|string|max:255',
            'publisher' => 'nullable|string|max:255',
            'form_language' => 'nullable|string|max:40',
            'level' => ['nullable', Rule::in(Bookshop::LEVELS)],
            'published_year' => 'nullable|integer|min:1400|max:' . (now()->year + 1),
            'shelf' => 'nullable|string|max:50',
            'category_id' => ['nullable', TenantRule::exists('categories')],
            'barcode' => ['nullable', 'string', 'max:64', TenantRule::unique('items', 'barcode')->ignore($this->editingId)],
            'cost' => 'nullable|numeric|min:0',
            'price' => 'required|numeric|min:0',
            'stock' => $this->editingId ? 'nullable' : 'required|integer|min:0|max:1000000',
            'low_stock_alert' => 'nullable|integer|min:0',
        ], [], [
            'form_language' => __('Language'),
            'published_year' => __('Year'),
        ]);

        $fields = [
            'title' => $data['title'],
            'author' => $data['author'] ?: null,
            'publisher' => $data['publisher'] ?: null,
            'language' => $data['form_language'] ?: null,
            'level' => $data['level'] ?: null,
            'published_year' => $data['published_year'] ?: null,
            'shelf' => $data['shelf'] ?: null,
            'category_id' => $data['category_id'] ?: null,
            'barcode' => trim((string) $data['barcode']) ?: null,
            'cost' => (float) ($data['cost'] ?: 0),
            'price' => (float) $data['price'],
            'low_stock_alert' => $data['low_stock_alert'] === '' ? null : (int) $data['low_stock_alert'],
        ];

        if ($this->editingId) {
            $book = Item::findOrFail($this->editingId);
            $book->update([
                'name' => $fields['title'],
                'author' => $fields['author'],
                'publisher' => $fields['publisher'],
                'language' => $fields['language'],
                'level' => $fields['level'],
                'published_year' => $fields['published_year'],
                'shelf' => $fields['shelf'],
                'category_id' => $fields['category_id'],
                'barcode' => $fields['barcode'] ?? $book->barcode,
                'each_price' => $fields['cost'],
                'low_stock_alert' => $fields['low_stock_alert'],
            ]);
            ItemUnit::updateOrCreate(['item_id' => $book->id, 'unit_id' => Bookshop::copyUnit()->id], ['price' => round($fields['price'], 2)]);
            $message = __('Book updated.');
        } else {
            Bookshop::createBook($fields + ['stock' => (int) $data['stock']]);
            $message = __('Book added.');
        }

        $this->closeForm();
        $this->dispatch('swal:message', ['icon' => 'success', 'title' => $message]);
    }

    public function delete(int $id): void
    {
        Permissions::authorize('items.delete');
        $this->deleteId = $id;
        $this->dispatch('swal:confirm', [
            'title' => __('Delete this book?'),
            'text' => Item::find($id)?->name,
            'icon' => 'warning',
            'onConfirm' => 'bookDeleteConfirmed',
        ]);
    }

    #[On('bookDeleteConfirmed')]
    public function deleteConfirmed(): void
    {
        Permissions::authorize('items.delete');
        $book = Item::findOrFail($this->deleteId);

        if (InvoiceItem::where('item_id', $book->id)->exists() || PurchaseItem::where('item_id', $book->id)->exists()) {
            $this->dispatch('swal:message', ['icon' => 'error', 'title' => __('Cannot delete'), 'text' => __('This book was sold or bought, so it is kept for the records. Set its stock to 0 instead.')]);
            return;
        }

        $book->delete();
        $this->deleteId = null;
        $this->dispatch('swal:message', ['icon' => 'success', 'title' => __('Book deleted.')]);
    }

    public function render()
    {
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
            ->when($this->categoryId !== '', fn ($q) => $q->where('category_id', (int) $this->categoryId))
            ->when($this->lowOnly, fn ($q) => $q->lowStock())
            ->orderBy('name')
            ->paginate(25);

        $prices = ItemUnit::whereIn('item_id', $books->pluck('id'))->where('unit_id', Bookshop::copyUnit()->id)->pluck('price', 'item_id');

        return view('livewire.books', [
            'books' => $books,
            'prices' => $prices,
            'categories' => Category::orderBy('name')->get(['id', 'name']),
            'languages' => Bookshop::LANGUAGES,
            'levels' => Bookshop::LEVELS,
            'totalBooks' => Item::count(),
            'totalCopies' => (int) Item::sum('left_stock'),
        ]);
    }
}
