<?php
namespace App\Livewire;

use App\Support\{DefaultRecords, Permissions};
use Livewire\Attributes\{Layout, Locked};
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.app')]
class Shops extends Component
{
    use WithFileUploads;
    public $name, $phone, $address, $logo, $thankyou_text, $description;
    #[Locked]
    public int $shop_id;
    #[Locked]
    public $existingLogo;

    public function mount(): void
    {
        $shop = DefaultRecords::shop();
        $this->shop_id = $shop->id;
        foreach (['name', 'phone', 'address', 'thankyou_text', 'description'] as $field) { $this->$field = $shop->$field; }
        $this->existingLogo = $shop->logo;
    }

    public function store(): void
    {
        Permissions::authorize('shops.edit');
        $data = $this->validate([
            'name' => 'required|string|max:255', 'phone' => 'nullable|string|max:50',
            'address' => 'nullable|string|max:500', 'logo' => 'nullable|image|max:2048',
            'thankyou_text' => 'nullable|string|max:500', 'description' => 'nullable|string|max:500',
        ]);
        unset($data['logo']);
        $shop = DefaultRecords::shop();
        if ($this->logo) { $data['logo'] = $this->logo->store('logos', 'public'); }
        $shop->update($data);
        $this->existingLogo = $shop->logo;
        $this->logo = null;
        $this->dispatch('swal:message', ['icon' => 'success', 'title' => __('Shop Updated Successfully.')]);
    }

    public function render()
    {
        return view('livewire.shops.index');
    }
}
