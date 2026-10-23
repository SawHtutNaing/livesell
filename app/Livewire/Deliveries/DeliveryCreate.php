<?php

namespace App\Livewire\Deliveries;

use App\Support\Permissions;
use App\Models\Delivery;
use Livewire\Component;
use Livewire\Attributes\Layout;
use App\Support\TenantRule;

#[Layout('layouts.app')]
class DeliveryCreate extends Component
{
    public function mount(): void
    {
        Permissions::authorize('deliveries.create');
    }

    public string $name = '';

    public function rules()
    {
        return [
            'name' => ['required', 'string', 'max:255', TenantRule::unique('deliveries', 'name')],
        ];
    }

    public function render()
    {
        return view('livewire.deliveries.delivery-create');
    }

    public function save()
    {
        Permissions::authorize('deliveries.create');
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
