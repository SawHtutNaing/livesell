<?php

namespace App\Livewire;

use App\Models\Owner;
use Livewire\Component;
use Livewire\WithPagination;

class Owners extends Component
{
    use WithPagination;

    public $name;
    public $owner_id;
    public $isOpen = 0;
    public $search = '';

    public function render()
    {
        $owners = Owner::where('name', 'like', '%' . $this->search . '%')->paginate(10);
        return view('livewire.owners.index', [
            'owners' => $owners,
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
        $this->owner_id = '';
    }

    public function store()
    {
        $this->validate([
            'name' => 'required',
        ]);

        Owner::updateOrCreate(['id' => $this->owner_id], [
            'name' => $this->name,
        ]);

        session()->flash('message',
            $this->owner_id ? 'Owner Updated Successfully.' : 'Owner Created Successfully.');

        $this->closeModal();
        $this->resetInputFields();
    }

    public function edit($id)
    {
        $owner = Owner::findOrFail($id);
        $this->owner_id = $id;
        $this->name = $owner->name;

        $this->openModal();
    }

    public function delete($id)
    {
        Owner::find($id)->delete();
        session()->flash('message', 'Owner Deleted Successfully.');
    }
}
