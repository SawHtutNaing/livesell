<?php

namespace App\Livewire\ExpenseGroups;

use App\Support\Permissions;
use App\Models\ExpenseGroup;
use Livewire\Component;
use Livewire\Attributes\Layout;

#[Layout('layouts.app')]


class ExpenseGroupEdit extends Component
{
    public ExpenseGroup $expenseGroup;
    public $name;
    public $description;

    protected $rules = [
        'name' => 'required|string|max:255',
        'description' => 'nullable|string|max:1000',
    ];

    public function mount(ExpenseGroup $expenseGroup)
    {
        Permissions::authorize('expenses.edit');
        $this->expenseGroup = $expenseGroup;
        $this->name = $expenseGroup->name;
        $this->description = $expenseGroup->description;
    }

    public function update()
    {
        Permissions::authorize('expenses.edit');
        $this->validate();

        $this->expenseGroup->update([
            'name' => $this->name,
            'description' => $this->description,
        ]);

        session()->flash('swal', [
            'icon' => 'success',
            'title' => __('Expense Group updated successfully!'),
        ]);

        return redirect()->route('expense-groups.list');
    }

    public function render()
    {
        return view('livewire.expense-groups.expense-group-edit');
    }
}
