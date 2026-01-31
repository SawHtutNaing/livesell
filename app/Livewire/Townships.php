<?php

namespace App\Livewire;

use App\Models\Township;
use Livewire\Component;
use Livewire\WithPagination;

class Townships extends Component
{
    use WithPagination;

    public $name;
    public $township_id;
    public $isOpen = 0;
    public $search = '';

    public function render()
    {
        $townships = Township::where('name', 'like', '%' . $this->search . '%')->paginate(10);
        return view('livewire.townships.index', [
            'townships' => $townships,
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
        $this->township_id = '';
    }

    public function store()
    {
        $this->validate([
            'name' => 'required',
        ]);

        Township::updateOrCreate(['id' => $this->township_id], [
            'name' => $this->name,
        ]);

        session()->flash('message',
            $this->township_id ? 'Township Updated Successfully.' : 'Township Created Successfully.');

        $this->closeModal();
        $this->resetInputFields();
    }

    public function edit($id)
    {
        $township = Township::findOrFail($id);
        $this->township_id = $id;
        $this->name = $township->name;

        $this->openModal();
    }

    public function delete($id)
    {
        Township::find($id)->delete();
        session()->flash('message', 'Township Deleted Successfully.');
    }
}
