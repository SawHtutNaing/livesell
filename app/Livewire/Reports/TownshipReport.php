<?php

namespace App\Livewire\Reports;

use Livewire\Component;
use App\Models\Township;
use Livewire\WithPagination;
use Illuminate\Support\Facades\DB;

class TownshipReport extends Component
{
    use WithPagination;

    public $search = '';

    public function render()
    {
        $townships = Township::query()
            ->when($this->search, function ($query) {
                $query->where('name', 'like', '%' . $this->search . '%');
            })
            ->withCount(['invoices' => function ($query) {
                $query->where('invoice_type', 'sell');
            }])
            ->orderBy('name')
            ->paginate(10);

        return view('livewire.reports.township-report', [
            'townships' => $townships,
        ]);
    }
}