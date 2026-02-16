<?php

namespace App\Livewire\Deliveries;

use App\Models\Delivery;
use Livewire\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Authorize;
use Livewire\Attributes\Validate;

#[Authorize('manage-deliveries')]
#[Layout('layouts.app')]
class DeliveryCreate extends Component
{
    #[Validate('required|string|max:255|unique:deliveries,name')]
    public string $name = '';

    public function render()
    {
        return view('livewire.deliveries.delivery-create');
    }

    public function save()
    {
        $this->validate();

        Delivery::create([
            'name' => $this->name,
        ]);

        $this->dispatch('swal:message', [
            'icon' => 'success',
            'title' => 'Delivery created successfully!',
        ]);

        return $this->redirect('/deliveries', navigate: true);
    }
}
