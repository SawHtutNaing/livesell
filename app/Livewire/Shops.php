<?php

namespace App\Livewire;

use App\Support\Permissions;
use App\Models\Shop;
use Livewire\Component;
use Livewire\WithPagination;
use Livewire\WithFileUploads;
use Livewire\Attributes\On; // Added this line

class Shops extends Component
{
    use WithPagination, WithFileUploads;

    public $name, $phone, $address, $logo, $thankyou_text, $description, $shop_id;
    public $isOpen = 0;
    public $search = '';
    public $existingLogo;
    public $shopIdToDelete; // Added public property for deletion

    public function render()
    {
        $shops = Shop::where('name', 'like', '%' . $this->search . '%')->paginate(10);
        return view('livewire.shops.index', [
            'shops' => $shops
        ]);
    }

    public function create()
    {
        Permissions::authorize('shops.create');
        $this->resetInputFields();
        $this->openModal();
    }

    public function openModal()
    {
        $this->isOpen = true;
    }

    public function closeModal()
    {
        $this->isOpen = false;
    }

    private function resetInputFields()
    {
        $this->name = '';
        $this->phone = '';
        $this->address = '';
        $this->logo = null;
        $this->thankyou_text = '';
        $this->description = '';
        $this->shop_id = '';
        $this->existingLogo = null;
    }

    public function store()
    {
        Permissions::authorize($this->shop_id ? 'shops.edit' : 'shops.create');
        $this->validate([
            'name' => 'required|string|max:255',
            'phone' => 'nullable|string|max:50',
            'address' => 'nullable|string|max:500',
            'logo' => 'nullable|image|max:2048', // 2 MB
            'thankyou_text' => 'nullable|string|max:500',
            'description' => 'nullable|string|max:500',
        ]);

        $logoPath = $this->existingLogo;
        if ($this->logo) {
            $logoPath = $this->logo->store('logos', 'public');
        }

        Shop::updateOrCreate(['id' => $this->shop_id], [
            'name' => $this->name,
            'phone' => $this->phone,
            'address' => $this->address,
            'logo' => $logoPath,
            'thankyou_text' => $this->thankyou_text,
            'description' => $this->description,
        ]);

        $this->dispatch('swal:message', [
            'icon' => 'success',
            'title' => $this->shop_id ? __('Shop Updated Successfully.') : __('Shop Created Successfully.'),
        ]);

        $this->closeModal();
        $this->resetInputFields();
    }

    public function edit($id)
    {
        Permissions::authorize('shops.edit');
        $shop = Shop::findOrFail($id);
        $this->shop_id = $id;
        $this->name = $shop->name;
        $this->phone = $shop->phone;
        $this->address = $shop->address;
        $this->thankyou_text = $shop->thankyou_text;
        $this->description = $shop->description;
        $this->existingLogo = $shop->logo;


        $this->openModal();
    }

    public function delete($id)
    {
        Permissions::authorize('shops.delete');
        $this->dispatch('swal:confirm', [
            'title' => __('Are you sure?'),
            'text' => __('You will not be able to recover this shop!'),
            'icon' => 'warning',
            'confirmButtonText' => __('Yes, delete it!'),
            'onConfirm' => 'deleteConfirmed', // This event will be dispatched if confirmed
        ]);
        $this->shopIdToDelete = $id;
    }

    #[On('deleteConfirmed')]
    public function deleteConfirmed(): void
    {
        Permissions::authorize('shops.delete');
        // Deleting a shop would delete all of its invoices with it
        if (\App\Models\Invoice::where('shop_id', $this->shopIdToDelete)->exists()) {
            $this->dispatch('swal:message', ['icon' => 'error', 'title' => __('Cannot delete'), 'text' => __('This shop has invoices, so it cannot be deleted.')]);
            return;
        }
        Shop::findOrFail($this->shopIdToDelete)->delete();
        $this->dispatch('swal:message', [
            'icon' => 'success',
            'title' => __('Shop Deleted Successfully.'),
        ]);
    }
}
