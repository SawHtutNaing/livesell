<?php

namespace App\Livewire;

use App\Support\TenantRule;

use App\Support\Permissions;
use App\Models\Category;
use Livewire\Component;
use Livewire\WithPagination;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Validate;
use Livewire\Attributes\On;

#[Layout('layouts.app')]
class Categories extends Component
{
    use WithPagination;

    public ?Category $editing = null;
    public $categoryIdToDelete;

    public string $name = '';

    protected function rules(): array
    {
        return ['name' => ['required', 'string', 'max:255', TenantRule::unique('categories', 'name')->ignore($this->editing?->id)]];
    }

    public function render()
    {
        $categories = Category::latest()->paginate(10);

        return view('livewire.categories', [
            'categories' => $categories,
        ]);
    }

    public function save(): void
    {
        Permissions::authorize($this->editing ? 'categories.edit' : 'categories.create');
        $this->validate();

        if ($this->editing) {
            $this->editing->update([
                'name' => $this->name,
            ]);

            $this->dispatch('swal:message', [
                'icon' => 'success',
                'title' => __('Category updated successfully!'),
            ]);
        } else {
            Category::create([
                'name' => $this->name,
            ]);

            $this->dispatch('swal:message', [
                'icon' => 'success',
                'title' => __('Category created successfully!'),
            ]);
        }

        $this->resetForm();
    }

    public function edit(Category $category): void
    {
        Permissions::authorize('categories.edit');
        $this->editing = $category;
        $this->name = $category->name;
    }

    public function delete(Category $category): void
    {
        Permissions::authorize('categories.delete');
        $this->dispatch('swal:confirm', [
            'title' => __('Are you sure?'),
            'text' => __('You will not be able to recover this category!'),
            'icon' => 'warning',
            'confirmButtonText' => __('Yes, delete it!'),
            'onConfirm' => 'deleteConfirmed',
        ]);
        $this->categoryIdToDelete = $category->id;
    }

    #[On('deleteConfirmed')]
    public function deleteConfirmed(): void
    {
        Permissions::authorize('categories.delete');
        $category = Category::findOrFail($this->categoryIdToDelete);
        if (\App\Models\Item::where('category_id', $category->id)->exists()) {
            $this->dispatch('swal:message', ['icon' => 'error', 'title' => __('Cannot delete'), 'text' => __('This category has items. Move the items to another category first.')]);
            return;
        }
        $category->delete();

        $this->dispatch('swal:message', [
            'icon' => 'success',
            'title' => __('Category deleted successfully!'),
        ]);

        $this->resetForm();
    }

    public function cancel(): void
    {
        $this->resetForm();
    }

    private function resetForm(): void
    {
        $this->reset('name', 'editing');
    }
}
