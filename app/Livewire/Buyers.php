<?php

namespace App\Livewire;

use App\Models\Buyer;
use Livewire\Component;
use Livewire\WithPagination;

class Buyers extends Component
{
    use WithPagination;

    public $name, $address, $phone, $buyer_id;
    public $isOpen = 0;
    public $search = '';

    public function render()
    {
        $buyers = Buyer::where('name', 'like', '%' . $this->search . '%')->paginate(10);
        return view('livewire.buyers.index', [
            'buyers' => $buyers
        ]);
    }

    public function create()
    {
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
        $this->address = '';
        $this->phone = '';
        $this->buyer_id = '';
    }

    public function store()
    {
        $this->validate([
            'name' => 'required',
            'address' => 'nullable',
            'phone' => 'nullable',
        ]);

        Buyer::updateOrCreate(['id' => $this->buyer_id], [
            'name' => $this->name,
            'address' => $this->address,
            'phone' => $this->phone,
        ]);

        session()->flash('message',
            $this->buyer_id ? 'CustomerUpdated Successfully.' : 'CustomerCreated Successfully.');

        $this->closeModal();
        $this->resetInputFields();
    }

    public function edit($id)
    {
        $buyer = Buyer::findOrFail($id);
        $this->buyer_id = $id;
        $this->name = $buyer->name;
        $this->address = $buyer->address;
        $this->phone = $buyer->phone;

        $this->openModal();
    }

    public function delete($id)
    {
        Buyer::find($id)->delete();
        session()->flash('message', 'CustomerDeleted Successfully.');
    }
}
