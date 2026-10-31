<?php

namespace App\Livewire\ExpenseDetails;

use App\Support\Permissions;
use App\Models\ExpenseDetail;
use App\Models\ExpenseGroup;
use Livewire\Component;
use Livewire\Attributes\Layout;

#[Layout('layouts.app')]


class ExpenseDetailCreate extends Component
{
    public ExpenseGroup $expenseGroup;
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

    public function mount(ExpenseGroup $expenseGroup)
    {
        Permissions::authorize('expenses.create');
        $this->expenseGroup = $expenseGroup;
        $this->date = now()->format('Y-m-d'); // Default to today's date
    }

    public function store()
    {
        Permissions::authorize('expenses.create');
        $this->validate();

        $this->expenseGroup->expenseDetails()->create([
            'name' => $this->name,
            'amount' => $this->amount,
            'date' => $this->date,
            'description' => $this->description,
        ]);

        session()->flash('swal', [
            'icon' => 'success',
            'title' => __('Expense Detail created successfully!'),
        ]);

        return redirect()->route('expense-groups.details.list', $this->expenseGroup);
    }

    public function render()
    {
        return view('livewire.expense-details.expense-detail-create');
    }
}
