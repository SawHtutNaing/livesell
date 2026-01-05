<?php

namespace App\Livewire\Deliveries;

use App\Models\Delivery;
use Livewire\Component;
use Livewire\WithPagination;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Authorize;

#[Authorize('manage-deliveries')]
#[Layout('layouts.app')]
class DeliveryList extends Component
{
    use WithPagination;

    public string $search = '';

    public function render()
    {
        $deliveries = Delivery::where('name', 'like', "%{$this->search}%")
            ->latest()
            ->paginate(10);

        return view('livewire.deliveries.delivery-list', [
            'deliveries' => $deliveries,
        ]);
    }

    public function delete(Delivery $delivery): void
    {
        $delivery->delete();
        session()->flash('success', 'Delivery deleted successfully.');
    }
}
