<?php

namespace App\Livewire;

use App\Support\Permissions;
use App\Models\Owner;
use Livewire\Component;
use Livewire\WithPagination;
use Livewire\Attributes\On; // Added this line

class Owners extends Component
{
    use WithPagination;

    public $name;
    public $owner_id;
    public $isOpen = 0;
    public $search = '';
    public $ownerIdToDelete; // Added public property for deletion

    public function render()
    {
        $owners = Owner::where('name', 'like', '%' . $this->search . '%')->paginate(10);
        return view('livewire.owners.index', [
            'owners' => $owners,
        ]);
    }

    public function create()
    {
        Permissions::authorize('owners.create');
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
        Permissions::authorize($this->owner_id ? 'owners.edit' : 'owners.create');
        $this->validate([
            'name' => 'required',
        ]);

        Owner::updateOrCreate(['id' => $this->owner_id], [
            'name' => $this->name,
        ]);

        $this->dispatch('swal:message', [
            'icon' => 'success',
            'title' => $this->owner_id ? 'Owner Updated Successfully.' : 'Owner Created Successfully.',
        ]);

        $this->closeModal();
        $this->resetInputFields();
    }

    public function edit($id)
    {
        Permissions::authorize('owners.edit');
        $owner = Owner::findOrFail($id);
        $this->owner_id = $id;
        $this->name = $owner->name;

        $this->openModal();
    }

    public function delete($id)
    {
        Permissions::authorize('owners.delete');
        $this->dispatch('swal:confirm', [
            'title' => 'Are you sure?',
            'text' => 'You will not be able to recover this owner!',
            'icon' => 'warning',
            'confirmButtonText' => 'Yes, delete it!',
            'onConfirm' => 'deleteConfirmed', // This event will be dispatched if confirmed
        ]);
        $this->ownerIdToDelete = $id;
    }

    #[On('deleteConfirmed')]
    public function deleteConfirmed(): void
    {
        Permissions::authorize('owners.delete');
        Owner::find($this->ownerIdToDelete)->delete();
        $this->dispatch('swal:message', [
            'icon' => 'success',
            'title' => 'Owner Deleted Successfully.',
        ]);
    }
}
