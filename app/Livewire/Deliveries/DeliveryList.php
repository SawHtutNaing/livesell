<?php

namespace App\Livewire\Deliveries;

use App\Support\Permissions;
use App\Models\Delivery;
use Livewire\Component;
use Livewire\WithPagination;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On; // Added this line

#[Layout('layouts.app')]
class DeliveryList extends Component
{
    use WithPagination;

    public string $search = '';
    public $deliveryIdToDelete; // Added public property for deletion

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
        Permissions::authorize('deliveries.delete');
        $this->dispatch('swal:confirm', [
            'title' => __('Are you sure?'),
            'text' => __('You will not be able to recover this delivery!'),
            'icon' => 'warning',
            'confirmButtonText' => __('Yes, delete it!'),
            'onConfirm' => 'deleteConfirmed', // This event will be dispatched if confirmed
        ]);
        $this->deliveryIdToDelete = $delivery->id;
    }

    #[On('deleteConfirmed')]
    public function deleteConfirmed(): void
    {
        Permissions::authorize('deliveries.delete');
        $delivery = Delivery::findOrFail($this->deliveryIdToDelete);
        $delivery->delete();
        $this->dispatch('swal:message', [
            'icon' => 'success',
            'title' => __('Delivery deleted successfully!'),
        ]);
    }
}
