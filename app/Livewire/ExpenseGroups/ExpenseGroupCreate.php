<?php

namespace App\Livewire\ExpenseGroups;

use App\Support\Permissions;
use App\Models\ExpenseGroup;
use Livewire\Component;
use Livewire\Attributes\Layout;

#[Layout('layouts.app')]

class ExpenseGroupCreate extends Component
{
    public function mount(): void
    {
        Permissions::authorize('expenses.create');
    }

    public $name;
    public $description;

    protected $rules = [
        'name' => 'required|string|max:255',
        'description' => 'nullable|string',
    ];

    public function store()
    {
        Permissions::authorize('expenses.create');
        $this->validate();

        ExpenseGroup::create([
            'name' => $this->name,
            'description' => $this->description,
        ]);

        $this->dispatch('swal:message', [
            'icon' => 'success',
            'title' => 'Expense Group created successfully!',
        ]);

        return redirect()->route('expense-groups.list');
    }

    public function render()
    {
        return view('livewire.expense-groups.expense-group-create');
    }
}
