<?php

namespace App\Livewire\ExpenseGroups;

use App\Models\ExpenseGroup;
use Livewire\Component;
use Livewire\WithPagination;

class ExpenseGroupList extends Component
{
    use WithPagination;

    public function render()
    {
        return view('livewire.expense-groups.expense-group-list', [
            'expenseGroups' => ExpenseGroup::paginate(10),
        ]);
    }

    public function delete(ExpenseGroup $expenseGroup)
    {
        $expenseGroup->delete();
    }
}
