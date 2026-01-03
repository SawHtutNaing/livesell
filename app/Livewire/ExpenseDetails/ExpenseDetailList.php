<?php

namespace App\Livewire\ExpenseDetails;

use App\Models\ExpenseGroup;
use Livewire\Component;
use Livewire\WithPagination;

class ExpenseDetailList extends Component
{
    use WithPagination;

    public ExpenseGroup $expenseGroup;

    public function mount(ExpenseGroup $expenseGroup)
    {
        $this->expenseGroup = $expenseGroup;
    }

    public function render()
    {
        return view('livewire.expense-details.expense-detail-list', [
            'expenseDetails' => $this->expenseGroup->expenseDetails()->paginate(10),
        ]);
    }

    public function delete(int $expenseDetailId)
    {
        $this->expenseGroup->expenseDetails()->findOrFail($expenseDetailId)->delete();
        session()->flash('message', 'Expense Detail deleted successfully.');
    }
}
