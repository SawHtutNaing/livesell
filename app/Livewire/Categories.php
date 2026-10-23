<?php

namespace App\Livewire;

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

    #[Validate('required|string|max:255')]
    public string $name = '';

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
                'title' => 'Category updated successfully!',
            ]);
        } else {
            Category::create([
                'name' => $this->name,
            ]);

            $this->dispatch('swal:message', [
                'icon' => 'success',
                'title' => 'Category created successfully!',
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
            'title' => 'Are you sure?',
            'text' => 'You will not be able to recover this category!',
            'icon' => 'warning',
            'confirmButtonText' => 'Yes, delete it!',
            'onConfirm' => 'deleteConfirmed',
        ]);
        $this->categoryIdToDelete = $category->id;
    }

    #[On('deleteConfirmed')]
    public function deleteConfirmed(): void
    {
        Permissions::authorize('categories.delete');
        $category = Category::findOrFail($this->categoryIdToDelete);
        $category->delete();

        $this->dispatch('swal:message', [
            'icon' => 'success',
            'title' => 'Category deleted successfully!',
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
