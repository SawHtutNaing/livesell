<?php

namespace App\Livewire\ExpenseGroups;

use App\Models\ExpenseGroup;
use Livewire\Component;

class ExpenseGroupCreate extends Component
{
    public $name;
    public $description;

    protected $rules = [
        'name' => 'required|string|max:255',
        'description' => 'nullable|string',
    ];

    public function store()
    {
        $this->validate();

        ExpenseGroup::create([
            'name' => $this->name,
            'description' => $this->description,
        ]);

        session()->flash('message', 'Expense Group created successfully.');

        return redirect()->route('expense-groups.list');
    }

    public function render()
    {
        return view('livewire.expense-groups.expense-group-create');
    }
}
