<?php

namespace App\Livewire\Logs;

use App\Models\Log;
use App\Models\Invoice;
use Livewire\Component;
use Livewire\WithPagination;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Authorize;

#[Authorize('view-logs')]
#[Layout('layouts.app')]
class InvoiceLogs extends Component
{
    use WithPagination;

    public string $search = '';

    public function render()
    {
        $logs = Log::with('user')
            ->where('loggable_type', Invoice::class)
            ->where(function ($query) {
                $query->where('action', 'like', "%{$this->search}%")
                      ->orWhereHas('user', function ($query) {
                          $query->where('name', 'like', "%{$this->search}%");
                      });
            })
            ->latest()
            ->paginate(10);

        return view('livewire.logs.invoice-logs', [
            'logs' => $logs,
        ]);
    }
}
