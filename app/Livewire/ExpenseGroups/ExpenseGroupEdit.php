<?php

namespace App\Livewire\ExpenseGroups;

use App\Models\ExpenseGroup;
use Livewire\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Authorize;

#[Authorize('manage-expenses')]
#[Layout('layouts.app')]


class ExpenseGroupEdit extends Component
{
    public ExpenseGroup $expenseGroup;
    public $name;
    public $description;

    protected $rules = [
        'name' => 'required|string|max:255',
        'description' => 'nullable|string',
    ];

    public function mount(ExpenseGroup $expenseGroup)
    {
        $this->expenseGroup = $expenseGroup;
        $this->name = $expenseGroup->name;
        $this->description = $expenseGroup->description;
    }

    public function update()
    {
        $this->validate();

        $this->expenseGroup->update([
            'name' => $this->name,
            'description' => $this->description,
        ]);

        $this->dispatch('swal:message', [
            'icon' => 'success',
            'title' => 'Expense Group updated successfully!',
        ]);

        return redirect()->route('expense-groups.list');
    }

    public function render()
    {
        return view('livewire.expense-groups.expense-group-edit');
    }
}
