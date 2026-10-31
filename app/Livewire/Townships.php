<?php

namespace App\Livewire;

use App\Support\TenantRule;

use App\Support\Permissions;
use App\Models\Township;
use Livewire\Component;
use Livewire\WithPagination;
use Livewire\Attributes\On; // Added this line

class Townships extends Component
{
    use WithPagination;

    public $name;
    public $township_id;
    public $isOpen = 0;
    public $search = '';
    public $townshipIdToDelete; // Added public property for deletion

    public function render()
    {
        $townships = Township::where('name', 'like', '%' . $this->search . '%')->paginate(10);
        return view('livewire.townships.index', [
            'townships' => $townships,
        ]);
    }

    public function create()
    {
        Permissions::authorize('townships.create');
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
        Permissions::authorize($this->township_id ? 'townships.edit' : 'townships.create');
        $this->validate([
            'name' => ['required', 'string', 'max:255', TenantRule::unique('townships', 'name')->ignore($this->township_id)],
        ]);

        Township::updateOrCreate(['id' => $this->township_id], [
            'name' => $this->name,
        ]);

        $this->dispatch('swal:message', [
            'icon' => 'success',
            'title' => $this->township_id ? __('Township Updated Successfully.') : __('Township Created Successfully.'),
        ]);

        $this->closeModal();
        $this->resetInputFields();
    }

    public function edit($id)
    {
        Permissions::authorize('townships.edit');
        $township = Township::findOrFail($id);
        $this->township_id = $id;
        $this->name = $township->name;

        $this->openModal();
    }

    public function delete($id)
    {
        Permissions::authorize('townships.delete');
        $this->dispatch('swal:confirm', [
            'title' => __('Are you sure?'),
            'text' => __('You will not be able to recover this township!'),
            'icon' => 'warning',
            'confirmButtonText' => __('Yes, delete it!'),
            'onConfirm' => 'deleteConfirmed', // This event will be dispatched if confirmed
        ]);
        $this->townshipIdToDelete = $id;
    }

    #[On('deleteConfirmed')]
    public function deleteConfirmed(): void
    {
        Permissions::authorize('townships.delete');
        // Deleting a township would delete its invoices with it
        if (\App\Models\Invoice::where('township_id', $this->townshipIdToDelete)->exists()) {
            $this->dispatch('swal:message', ['icon' => 'error', 'title' => __('Cannot delete'), 'text' => __('This township is used on invoices, so it cannot be deleted.')]);
            return;
        }
        Township::findOrFail($this->townshipIdToDelete)->delete();
        $this->dispatch('swal:message', [
            'icon' => 'success',
            'title' => __('Township Deleted Successfully.'),
        ]);
    }
}
