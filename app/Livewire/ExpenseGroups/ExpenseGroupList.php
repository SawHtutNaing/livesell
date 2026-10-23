<?php

namespace App\Livewire\ExpenseGroups;

use App\Support\Permissions;
use App\Models\ExpenseGroup;
use Livewire\Component;
use Livewire\WithPagination;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On; // Added this line

#[Layout('layouts.app')]
class ExpenseGroupList extends Component
{
    use WithPagination;

    public $expenseGroupIdToDelete; // Added public property for deletion

    public function render()
    {
        return view('livewire.expense-groups.expense-group-list', [
            'expenseGroups' => ExpenseGroup::paginate(10),
        ]);
    }

    public function delete(ExpenseGroup $expenseGroup)
    {
        Permissions::authorize('expenses.delete');
        $this->dispatch('swal:confirm', [
            'title' => 'Are you sure?',
            'text' => 'You will not be able to recover this expense group and its details!',
            'icon' => 'warning',
            'confirmButtonText' => 'Yes, delete it!',
            'onConfirm' => 'deleteConfirmed', // This event will be dispatched if confirmed
        ]);
        $this->expenseGroupIdToDelete = $expenseGroup->id;
    }

    #[On('deleteConfirmed')]
    public function deleteConfirmed(): void
    {
        Permissions::authorize('expenses.delete');
        $expenseGroup = ExpenseGroup::findOrFail($this->expenseGroupIdToDelete);
        $expenseGroup->delete();
        $this->dispatch('swal:message', [
            'icon' => 'success',
            'title' => 'Expense group deleted successfully!',
        ]);
    }
}
