<?php

namespace App\Livewire\ExpenseDetails;

use App\Support\Permissions;
use App\Models\ExpenseDetail;
use Livewire\Component;
use Livewire\Attributes\Layout;

#[Layout('layouts.app')]


class ExpenseDetailEdit extends Component
{
    public ExpenseDetail $expenseDetail;
    public $name;
    public $amount;
    public $date;
    public $description;

    protected $rules = [
        'name' => 'required|string|max:255',
        'amount' => 'required|numeric|min:0',
        'date' => 'required|date',
        'description' => 'nullable|string|max:1000',
    ];

    public function mount(ExpenseDetail $expenseDetail)
    {
        Permissions::authorize('expenses.edit');
        $this->expenseDetail = $expenseDetail;
        $this->name = $expenseDetail->name;
        $this->amount = $expenseDetail->amount;
        $this->date = $expenseDetail->date->format('Y-m-d');
        $this->description = $expenseDetail->description;
    }

    public function update()
    {
        Permissions::authorize('expenses.edit');
        $this->validate();

        $this->expenseDetail->update([
            'name' => $this->name,
            'amount' => $this->amount,
            'date' => $this->date,
            'description' => $this->description,
        ]);

        session()->flash('swal', [
            'icon' => 'success',
            'title' => __('Expense Detail updated successfully!'),
        ]);

        return redirect()->route('expense-groups.details.list', $this->expenseDetail->expenseGroup);
    }

    public function render()
    {
        return view('livewire.expense-details.expense-detail-edit');
    }
}
