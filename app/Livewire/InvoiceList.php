<?php

namespace App\Livewire;

use App\Models\Invoice;
use Livewire\Component;
use Livewire\WithPagination;
use Livewire\Attributes\Layout;

#[Layout('layouts.app')]
class InvoiceList extends Component
{
    use WithPagination;

    public string $search = '';

    public function render()
    {
        $invoices = Invoice::with('seller')
            ->where('invoice_number', 'like', "%{$this->search}%")
            ->orWhere('buyer_name', 'like', "%{$this->search}%")
            ->latest()
            ->paginate(10);

        return view('livewire.invoice-list', [
            'invoices' => $invoices
        ]);
    }
}