<?php

namespace App\Livewire\ExpenseDetails;

use App\Support\Permissions;
use App\Models\ExpenseGroup;
use Livewire\Component;
use Livewire\WithPagination;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On; // Added this line
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\ExpenseDetailsExport;

#[Layout('layouts.app')]
class ExpenseDetailList extends Component
{
    use WithPagination;

    public ExpenseGroup $expenseGroup;
    public string $search = '';
    public string $startDate = '';
    public string $endDate = '';
    public $expenseDetailIdToDelete; // Added public property for deletion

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
        Permissions::authorize('expenses.delete');
        $this->dispatch('swal:confirm', [
            'title' => __('Are you sure?'),
            'text' => __('You will not be able to recover this expense detail!'),
            'icon' => 'warning',
            'confirmButtonText' => __('Yes, delete it!'),
            'onConfirm' => 'deleteConfirmed', // This event will be dispatched if confirmed
        ]);
        $this->expenseDetailIdToDelete = $expenseDetailId;
    }

    #[On('deleteConfirmed')]
    public function deleteConfirmed(): void
    {
        Permissions::authorize('expenses.delete');
        $this->expenseGroup->expenseDetails()->findOrFail($this->expenseDetailIdToDelete)->delete();
        $this->dispatch('swal:message', [
            'icon' => 'success',
            'title' => __('Expense Detail deleted successfully!'),
        ]);
    }

    public function export()
    {
        return Excel::download(new ExpenseDetailsExport($this->expenseGroup->id, $this->search, $this->startDate, $this->endDate), 'expense_details_' . $this->expenseGroup->name . '.xlsx');
    }
}
