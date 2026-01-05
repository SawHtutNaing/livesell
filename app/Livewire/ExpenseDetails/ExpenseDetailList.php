<?php

namespace App\Livewire\ExpenseDetails;

use App\Models\ExpenseGroup;
use Livewire\Component;
use Livewire\WithPagination;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Authorize;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\ExpenseDetailsExport;

#[Authorize('manage-expenses')]
#[Layout('layouts.app')]
class ExpenseDetailList extends Component
{
    use WithPagination;

    public ExpenseGroup $expenseGroup;
    public string $search = '';
    public string $startDate = '';
    public string $endDate = '';

    public function mount(ExpenseGroup $expenseGroup)
    {
        $this->expenseGroup = $expenseGroup;
    }

    public function render()
    {
        $expenseDetails = $this->expenseGroup->expenseDetails()
            ->when($this->search, function ($query) {
                $query->where('name', 'like', "%{$this->search}%")
                      ->orWhere('description', 'like', "%{$this->search}%");
            })
            ->when($this->startDate && $this->endDate, function ($query) {
                $query->whereBetween('date', [$this->startDate, $this->endDate]);
            })
            ->paginate(10);

        return view('livewire.expense-details.expense-detail-list', [
            'expenseDetails' => $expenseDetails,
        ]);
    }

    public function delete(int $expenseDetailId)
    {
        $this->expenseGroup->expenseDetails()->findOrFail($expenseDetailId)->delete();
        session()->flash('message', 'Expense Detail deleted successfully.');
    }

    public function export()
    {
        return Excel::download(new ExpenseDetailsExport($this->expenseGroup->id, $this->search, $this->startDate, $this->endDate), 'expense_details_' . $this->expenseGroup->name . '.xlsx');
    }
}
