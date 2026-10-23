<?php

namespace App\Livewire\Deliveries;

use App\Support\Permissions;
use App\Support\TenantRule;
use App\Models\Delivery;
use Livewire\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Validate;
use Illuminate\Validation\Rule;

#[Layout('layouts.app')]
class DeliveryEdit extends Component
{
    public Delivery $delivery;

    #[Validate('required|string|max:255')]
    public string $name = '';

    public function mount(Delivery $delivery)
    {
        Permissions::authorize('deliveries.edit');
        $this->delivery = $delivery;
        $this->name = $delivery->name;
    }

    public function rules()
    {
        return [
            'name' => [
                'required',
                'string',
                'max:255',
                TenantRule::unique('deliveries', 'name')->ignore($this->delivery->id),
            ],
        ];
    }

    public function render()
    {
        return view('livewire.deliveries.delivery-edit');
    }

    public function save()
    {
        Permissions::authorize('deliveries.edit');
        $this->validate();

        $this->delivery->update([
            'name' => $this->name,
        ]);

        $this->dispatch('swal:message', [
            'icon' => 'success',
            'title' => 'Delivery updated successfully!',
        ]);

        return $this->redirect('/deliveries', navigate: true);
    }
}
