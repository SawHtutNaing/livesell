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
            'title' => __('Are you sure?'),
            'text' => __('You will not be able to recover this expense group and its details!'),
            'icon' => 'warning',
            'confirmButtonText' => __('Yes, delete it!'),
            'onConfirm' => 'deleteConfirmed', // This event will be dispatched if confirmed
        ]);
        $this->expenseGroupIdToDelete = $expenseGroup->id;
    }

    #[On('deleteConfirmed')]
    public function deleteConfirmed(): void
    {
        Permissions::authorize('expenses.delete');
        $expenseGroup = ExpenseGroup::findOrFail($this->expenseGroupIdToDelete);
        // Deleting a group would delete every expense in it
        if ($expenseGroup->expenseDetails()->exists()) {
            $this->dispatch('swal:message', ['icon' => 'error', 'title' => __('Cannot delete'), 'text' => __('This group has expenses. Delete its expenses first.')]);
            return;
        }
        $expenseGroup->delete();
        $this->dispatch('swal:message', [
            'icon' => 'success',
            'title' => __('Expense group deleted successfully!'),
        ]);
    }
}
